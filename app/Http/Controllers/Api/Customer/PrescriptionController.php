<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UploadPrescriptionRequest;
use App\Models\Order;
use App\Models\Prescription;
use App\Services\Prescriptions\PrescriptionRoutingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PrescriptionController extends Controller
{
    public function store(UploadPrescriptionRequest $request): JsonResponse
    {
        // 'local' disk - private by default, never served by a public URL.
        // For production, point FILESYSTEM_DISK at S3 with server-side
        // encryption (see .env.example) rather than the local filesystem.
        $path = $request->file('file')->store('prescriptions/'.$request->user()->id, 'local');

        $prescription = Prescription::create([
            'user_id' => $request->user()->id,
            'file_path' => $path,
            'verification_status' => 'pending',
        ]);

        return response()->json([
            'id' => $prescription->id,
            'verification_status' => $prescription->verification_status,
            'message' => 'Uploaded - a pharmacist will review it shortly.',
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $prescriptions = Prescription::where('user_id', $request->user()->id)
            ->with(['address', 'orders' => fn ($q) => $q->latest('id')->select('id', 'prescription_id', 'status', 'total_amount', 'created_at')])
            ->latest()
            ->get()
            ->map(fn (Prescription $prescription) => $this->present($prescription));

        return response()->json(['prescriptions' => $prescriptions]);
    }

    /**
     * Ask for an order from an uploaded prescription (approved or still
     * pending), delivered to one of the customer's saved addresses. The
     * address's pincode decides which franchise - or the admin - prepares
     * it. Can be repeated any number of times: while a request is open it
     * changes the address, after an order it asks for another one.
     */
    public function requestOrder(Request $request, Prescription $prescription, PrescriptionRoutingService $routing): JsonResponse
    {
        $request->validate(['address_id' => ['required', 'integer']]);

        try {
            $prescription = $routing->requestOrder($request->user(), $prescription, $request->integer('address_id'));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'prescription' => $this->present($prescription),
            'message' => 'Order requested - the pharmacy will prepare it and it will appear in your orders.',
        ]);
    }

    /**
     * order_id is the order that answered the customer's latest request -
     * null while a request is open, even if there are earlier orders, so
     * app versions that only know order_id show "requested" correctly.
     * "orders" has every order made from this prescription.
     */
    private function present(Prescription $prescription): array
    {
        return [
            'id' => $prescription->id,
            'order_id' => $prescription->order_request_pending ? null : $prescription->order_id,
            'verification_status' => $prescription->verification_status,
            'rejection_reason' => $prescription->rejection_reason,
            'verified_at' => $prescription->verified_at,
            'created_at' => $prescription->created_at,
            'order_requested_at' => $prescription->order_requested_at,
            'order_request_pending' => $prescription->order_request_pending,
            'order_request_count' => $prescription->order_request_count,
            'can_request_order' => $prescription->canRequestOrder(),
            'orders' => $prescription->orders->sortByDesc('id')->values()->map(fn (Order $order) => [
                'id' => $order->id,
                'status' => $order->status->value,
                'total_amount' => (string) $order->total_amount,
                'created_at' => $order->created_at,
            ]),
            'address' => $prescription->address ? [
                'id' => $prescription->address->id,
                'label' => $prescription->address->label,
                'line1' => $prescription->address->line1,
                'city' => $prescription->address->city,
                'state' => $prescription->address->state,
                'pincode' => $prescription->address->pincode,
            ] : null,
        ];
    }
}
