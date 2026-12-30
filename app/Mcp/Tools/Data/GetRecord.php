<?php

namespace App\Mcp\Tools\Data;

use App\Mcp\Support\AdminResources;
use App\Mcp\Support\RecordFilters;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Gets one record in full by id, optionally with related records (e.g. an order with its items, payments and customer).')]
class GetRecord extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->description('Resource name, e.g. "orders".')->required(),
            'id' => $schema->anyOf([$schema->integer(), $schema->string()])->description('Record id.')->required(),
            'with' => $schema->array()->items($schema->string())->description('Related records to include.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $resource = (string) $request->get('resource');

        $record = AdminResources::query($resource)
            ->with(RecordFilters::relations($resource, $request->get('with', [])))
            ->findOrFail($request->get('id'));

        return $this->json(['resource' => $resource, 'record' => AdminResources::present($record)]);
    }
}
