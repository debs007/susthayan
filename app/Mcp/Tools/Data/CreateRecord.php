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

#[Description('Creates a record of a resource that allows it (products, brands, categories, coupons, banners, articles, franchises, service pincodes, suppliers, addresses, lab tests / centres, doctors, hospitals, ...). Check describe_admin_data for the columns first. Slugs are filled in from the name when left out.')]
class CreateRecord extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->required(),
            'values' => $schema->object()->description('Column => value.')->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $resource = (string) $request->get('resource');
        $record = RecordWriter::create($resource, (array) $request->get('values', []));

        return $this->json(['created' => true, 'resource' => $resource, 'record' => AdminResources::present($record)]);
    }
}
