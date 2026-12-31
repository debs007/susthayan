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

#[Description('Takes a prescription away from the franchise it was routed to and puts it in the admin\'s own queue. Only while it is still waiting for an order.')]
class MovePrescriptionToAdmin extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return ['prescription_id' => $schema->integer()->required()];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $prescription = app(PrescriptionRoutingService::class)->moveToAdmin(Prescription::findOrFail($request->get('prescription_id')));

        return $this->json(['prescription_id' => $prescription->id, 'now_with' => 'admin', 'status' => $prescription->verification_status]);
    }
}
