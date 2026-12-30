<?php

namespace App\Mcp\Tools\Finance;

use App\Mcp\Tools\AdminTool;
use App\Models\FranchiseSettlement;
use App\Models\User;
use App\Services\Settlement\SettlementService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use RuntimeException;

#[IsDestructive]
#[Description('Releases (pays out) a generated franchise settlement through the payout gateway. Money leaves the account - confirm the franchise and amount with the user, then pass confirm: true.')]
class ReleaseSettlement extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'settlement_id' => $schema->integer()->required(),
            'confirm' => $schema->boolean()->description('Must be true, after the user agreed to this payout.')->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        if ($request->get('confirm') !== true) {
            throw new RuntimeException('Not released: confirm the payout with the user, then call again with confirm: true.');
        }

        $settlement = app(SettlementService::class)->release(FranchiseSettlement::findOrFail($request->get('settlement_id')));

        return $this->json(['settlement' => $settlement->toArray()]);
    }
}
