<?php

namespace App\Services\Prescriptions;

use App\Events\OrderStatusUpdated;
use App\Models\Address;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Orders\FranchiseAssignmentService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Who handles a prescription, and its review.
 *
 * Request: a customer taps an uploaded prescription (approved or still
 * pending) and picks a delivery address. The address's pincode routes it
 * to the active franchise serving that pincode - standard or super - or,
 * when nobody serves it, to the admin (franchise_id stays null). That
 * handler reviews it and creates the order; the customer then sees it
 * with their other orders.
 *
 * The same prescription can be requested again after an order was made,
 * as many times as the customer likes - each time it's routed afresh by
 * the address they pick. Asking again while a request is still open just
 * changes where it goes.
 *
 * Move to admin: the admin can take back any franchise-routed
 * prescription that's still waiting for an order.
 */
class PrescriptionRoutingService
{
    public function __construct(private readonly FranchiseAssignmentService $assignment) {}

    /**
     * @throws RuntimeException when the prescription can't take an order request
     */
    public function requestOrder(User $customer, Prescription $prescription, int $addressId): Prescription
    {
        if ((int) $prescription->user_id !== (int) $customer->id) {
            throw new RuntimeException('This prescription belongs to another account.');
        }

        if ($prescription->verification_status === 'rejected') {
            throw new RuntimeException('This prescription was rejected - please upload a new one.');
        }

        $address = Address::where('user_id', $customer->id)->find($addressId);

        if (! $address) {
            throw new RuntimeException('Pick one of your saved delivery addresses.');
        }

        $franchise = $this->assignment->franchiseForPincode($address->pincode);

        return DB::transaction(function () use ($prescription, $address, $franchise) {
            $prescription = Prescription::whereKey($prescription->id)->lockForUpdate()->firstOrFail();

            $prescription->update([
                'address_id' => $address->id,
                'franchise_id' => $franchise?->id,
                'order_requested_at' => now(),
                'order_request_count' => $prescription->order_request_count + ($prescription->order_request_pending ? 0 : 1),
                'order_request_pending' => true,
            ]);

            return $prescription->fresh(['address', 'franchise', 'orders']);
        });
    }

    /** Admin takes a franchise-routed prescription into its own queue. */
    public function moveToAdmin(Prescription $prescription): Prescription
    {
        if ($prescription->order_id !== null && ! $prescription->order_request_pending) {
            throw new RuntimeException('Nothing is waiting on the franchise for this prescription. You can create an order from it yourself, or move the existing order from its own page.');
        }

        $prescription->update(['franchise_id' => null]);

        return $prescription->fresh();
    }

    /**
     * Approve (optionally transcribing the medicines) or reject. Shared by
     * the admin and franchise portals so a decision means the same thing
     * whoever makes it.
     *
     * @param  list<string>  $medicines
     */
    public function verify(Prescription $prescription, User $reviewer, string $status, ?string $rejectionReason, array $medicines = []): Prescription
    {
        DB::transaction(function () use ($prescription, $reviewer, $status, $rejectionReason, $medicines) {
            $prescription->update([
                'verification_status' => $status,
                'verified_by' => $reviewer->id,
                'verified_at' => now(),
                'rejection_reason' => $status === 'rejected' ? $rejectionReason : null,
                // The customer is told to upload a new one, so nothing is waiting any more.
                ...($status === 'rejected' ? ['order_request_pending' => false] : []),
            ]);

            // Replaces rather than appends, so re-approving with a
            // corrected list doesn't leave stale lines behind.
            $medicines = array_values(array_filter(array_map('trim', $medicines), fn ($m) => $m !== ''));
            if ($status === 'approved' && $medicines !== []) {
                $prescription->medicines()->delete();
                $prescription->medicines()->createMany(array_map(fn ($name) => ['medicine_name' => $name], $medicines));
            }
        });

        if ($prescription->order_id) {
            OrderStatusUpdated::dispatch($prescription->order->fresh());
        }

        return $prescription->fresh();
    }
}
