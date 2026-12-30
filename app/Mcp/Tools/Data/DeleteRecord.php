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
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use RuntimeException;

#[IsDestructive]
#[Description('Deletes one record of a resource that allows deleting. A product with order or purchase history is only taken off the storefront. Confirm with the user first, then pass confirm: true.')]
class DeleteRecord extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->required(),
            'id' => $schema->anyOf([$schema->integer(), $schema->string()])->required(),
            'confirm' => $schema->boolean()->description('Must be true - only after the user has agreed to this deletion.')->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        if ($request->get('confirm') !== true) {
            throw new RuntimeException('Not deleted: ask the user to confirm, then call again with confirm: true.');
        }

        $resource = (string) $request->get('resource');
        $record = AdminResources::query($resource)->findOrFail($request->get('id'));
        $snapshot = AdminResources::present($record);

        return $this->json(['resource' => $resource, 'id' => $record->getKey(), 'result' => RecordWriter::delete($resource, $record), 'was' => $snapshot]);
    }
}
