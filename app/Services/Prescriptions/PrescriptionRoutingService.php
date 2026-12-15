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
 * Move to admin: the admin can take back any franchise-routed
 * prescription that doesn't have an order yet.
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

        if ($prescription->order_id !== null) {
            throw new RuntimeException("An order (#{$prescription->order_id}) has already been made from this prescription.");
        }

        $address = Address::where('user_id', $customer->id)->find($addressId);

        if (! $address) {
            throw new RuntimeException('Pick one of your saved delivery addresses.');
        }

        $franchise = $this->assignment->franchiseForPincode($address->pincode);

        $prescription->update([
            'address_id' => $address->id,
            'franchise_id' => $franchise?->id,
            'order_requested_at' => now(),
        ]);

        return $prescription->fresh(['address', 'franchise']);
    }

    /** Admin takes a franchise-routed prescription into its own queue. */
    public function moveToAdmin(Prescription $prescription): Prescription
    {
        if ($prescription->order_id !== null) {
            throw new RuntimeException('An order has already been made from this prescription - move the order instead.');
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
