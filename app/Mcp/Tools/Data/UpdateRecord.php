<?php

namespace App\Mcp\Tools\Data;

use App\Mcp\Support\AdminResources;
use App\Mcp\Support\RecordWriter;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[Description('Updates fields on one record of a writable resource (e.g. a product\'s manufacturer, a coupon\'s expiry, a franchise\'s phone, a customer\'s email, a support query\'s status). Orders, stock, payments, purchase orders, prescriptions and settlements change through their own tools instead.')]
class UpdateRecord extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->required(),
            'id' => $schema->anyOf([$schema->integer(), $schema->string()])->required(),
            'values' => $schema->object()->description('Column => new value. Only these fields change.')->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $resource = (string) $request->get('resource');
        $record = AdminResources::query($resource)->findOrFail($request->get('id'));
        $before = AdminResources::present($record);

        $record = RecordWriter::update($resource, $record, (array) $request->get('values', []));
        $after = AdminResources::present($record);

        return $this->json([
            'updated' => true,
            'resource' => $resource,
            'changes' => collect(array_keys((array) $request->get('values')))->mapWithKeys(fn ($f) => [$f => ['from' => $before[$f] ?? null, 'to' => $after[$f] ?? null]])->all(),
            'record' => $after,
        ]);
    }
}
