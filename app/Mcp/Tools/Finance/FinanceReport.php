<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\Reporting\ReportingService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('The accounting reports from Reports: sales_register (delivered / picked-up orders with invoice numbers), purchase_register (supplier invoices), gst_summary (output vs input GST), payment_mismatches (orders whose payment and status disagree). Optionally for one franchise.')]
class FinanceReport extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'report' => $schema->string()->enum(['sales_register', 'purchase_register', 'gst_summary', 'payment_mismatches'])->required(),
            'from' => $schema->string()->description('YYYY-MM-DD (not needed for payment_mismatches).'),
            'to' => $schema->string()->description('YYYY-MM-DD'),
            'franchise_id' => $schema->integer(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $reports = app(ReportingService::class);
        $report = (string) $request->get('report');

        if ($report === 'payment_mismatches') {
            return $this->json($reports->paymentMismatches());
        }

        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
            'franchise_id' => ['nullable', 'integer'],
        ]);

        $franchise = $data['franchise_id'] ?? null;

        $result = match ($report) {
            'sales_register' => $reports->salesRegister($data['from'], $data['to'], $franchise),
            'purchase_register' => $reports->purchaseRegister($data['from'], $data['to'], $franchise),
            'gst_summary' => $reports->gstSummary($data['from'], $data['to'], $franchise),
        };

        if ($result instanceof \Illuminate\Support\Collection && $result->count() > 500) {
            return $this->json(['rows' => $result->take(500)->values(), 'total_rows' => $result->count(), 'note' => 'First 500 rows - narrow the dates for the rest.']);
        }

        return $this->json($result);
    }
}
