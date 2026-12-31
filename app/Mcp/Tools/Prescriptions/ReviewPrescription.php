<?php

namespace App\Mcp\Tools\Prescriptions;

use App\Mcp\Tools\AdminTool;
use App\Models\Prescription;
use App\Models\User;
use App\Services\Prescriptions\PrescriptionRoutingService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Approves or rejects a prescription in the admin queue (franchise_id null), recording the Super Admin as the reviewer - same as the Verify action on the Prescriptions page. When approving, list the medicines read from it. You can\'t see the uploaded image through this connector: only approve after the user has checked the prescription file in the portal.')]
class ReviewPrescription extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'prescription_id' => $schema->integer()->required(),
            'decision' => $schema->string()->enum(['approved', 'rejected'])->required(),
            'rejection_reason' => $schema->string()->description('Required when rejecting.'),
            'medicines' => $schema->array()->items($schema->string())->description('Medicine names transcribed from it (when approving).'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $prescription = Prescription::findOrFail($request->get('prescription_id'));

        if ($prescription->franchise_id !== null) {
            throw new RuntimeException('This prescription is with a franchise - move it to admin first (move_prescription_to_admin).');
        }

        if ($request->get('decision') === 'rejected' && blank($request->get('rejection_reason'))) {
            throw new RuntimeException('Give a rejection_reason - the customer sees it.');
        }

        $prescription = app(PrescriptionRoutingService::class)->verify(
            $prescription,
            $admin,
            (string) $request->get('decision'),
            $request->get('rejection_reason'),
            (array) $request->get('medicines', []),
        );

        return $this->json([
            'prescription_id' => $prescription->id,
            'status' => $prescription->verification_status,
            'medicines' => $prescription->medicines()->pluck('medicine_name'),
            'next' => $prescription->verification_status === 'approved' ? 'Create the order in the portal: '.route('admin.prescriptions.create-order', $prescription).' (can be done as many times as needed) - or with create_delivery_order.' : null,
            'file_url' => route('admin.prescriptions.show', $prescription),
        ]);
    }
}
