<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\AdminTool;
use App\Models\Franchise;
use App\Models\User;
use App\Services\Settlement\SettlementService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Generates franchise settlements (what each franchise is owed for a period, after commission) - for one franchise, or every active franchise when franchise_id is left out. Overlapping periods and periods with no sales are skipped.')]
class GenerateSettlements extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'period_start' => $schema->string()->description('YYYY-MM-DD')->required(),
            'period_end' => $schema->string()->description('YYYY-MM-DD')->required(),
            'franchise_id' => $schema->integer(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start', 'before_or_equal:today'],
            'franchise_id' => ['nullable', 'integer'],
        ]);

        $service = app(SettlementService::class);

        if (! empty($data['franchise_id'])) {
            $settlement = $service->generate(Franchise::findOrFail($data['franchise_id']), $data['period_start'], $data['period_end']);

            return $this->json(['settlement' => $settlement->toArray()]);
        }

        $results = $service->generateForAllActiveFranchises($data['period_start'], $data['period_end']);

        return $this->json(['results' => $results->values()]);
    }
}
