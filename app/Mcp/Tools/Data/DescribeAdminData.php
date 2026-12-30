<?php

namespace App\Mcp\Tools\Data;

use App\Mcp\Support\AdminResources;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Lists every kind of record in the Susthayan admin system (products, orders, customers, stock, purchase orders, prescriptions, settlements, ...) and what can be done with each. Pass a resource name to get its columns, types, allowed values and relations. Start here before using list_records / create_record / update_record.')]
class DescribeAdminData extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->description('Optional: one resource name for its full column list.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $name = $request->get('resource');

        if ($name) {
            $resource = AdminResources::get($name);
            $writable = AdminResources::writableFields($name);

            return $this->json([
                'resource' => $name,
                'about' => $resource['about'],
                'can_update' => $resource['write'],
                'can_create' => $resource['create'],
                'can_delete' => $resource['delete'],
                'searchable' => $resource['search'],
                'relations' => $resource['with'],
                'columns' => collect(AdminResources::columns($name))
                    ->map(fn ($c, $col) => $c + ['writable' => $resource['write'] && in_array($col, $writable, true)])
                    ->all(),
            ]);
        }

        return $this->json([
            'note' => 'Money is in INR. Times are Asia/Kolkata. Use describe_admin_data with a resource for its columns.',
            'resources' => collect(AdminResources::all())->map(fn ($r, $key) => [
                'about' => $r['about'],
                'access' => ($r['write'] ?? false) ? 'read/write'.(($r['create'] ?? false) ? '/create' : '').(($r['delete'] ?? false) ? '/delete' : '') : 'read-only',
            ])->all(),
        ]);
    }
}
