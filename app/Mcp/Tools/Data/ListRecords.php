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
use RuntimeException;

#[IsReadOnly]
#[Description('Lists records of one resource (e.g. orders, products, customers, inventory) with filters, text search, sorting and paging. Returns at most 100 per page plus the total count. Long text is shortened - use get_record for the full record.')]
class ListRecords extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->description('Resource name from describe_admin_data, e.g. "orders".')->required(),
            'filters' => RecordFilters::schema($schema),
            'search' => $schema->string()->description('Free text over the resource\'s searchable columns (and the id).'),
            'sort' => $schema->string()->description('Column to sort by. Default: id.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Default desc (newest first).'),
            'page' => $schema->integer()->description('Page number, from 1.'),
            'per_page' => $schema->integer()->description('1-100, default 25.'),
            'with' => $schema->array()->items($schema->string())->description('Related records to include (see describe_admin_data relations).'),
            'fields' => $schema->array()->items($schema->string())->description('Only return these columns (id is always included).'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $resource = (string) $request->get('resource');
        $columns = AdminResources::columns($resource);
        $query = RecordFilters::apply(AdminResources::query($resource), $resource, (array) $request->get('filters', []), $request->get('search'));
        $table = $query->getModel()->getTable();

        $sort = $request->get('sort') ?: 'id';
        if (! isset($columns[$sort])) {
            throw new RuntimeException("Can't sort by \"{$sort}\" - not a column of {$resource}.");
        }

        $fields = array_values(array_filter((array) $request->get('fields', [])));
        if ($fields) {
            $unknown = array_diff($fields, array_keys($columns));
            if ($unknown) {
                throw new RuntimeException('Unknown fields: '.implode(', ', $unknown).'.');
            }
            $query->select(array_map(fn ($f) => $table.'.'.$f, array_unique(['id', ...$fields, ...$this->foreignKeys($fields, $columns)])));
        }

        $perPage = max(1, min(100, (int) ($request->get('per_page') ?: 25)));
        $page = max(1, (int) ($request->get('page') ?: 1));

        $paginator = $query
            ->with(RecordFilters::relations($resource, $request->get('with', [])))
            ->orderBy($table.'.'.$sort, $request->get('direction') === 'asc' ? 'asc' : 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        return $this->json([
            'resource' => $resource,
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'records' => collect($paginator->items())->map(fn ($r) => AdminResources::present($r, 400))->all(),
        ]);
    }

    /** Keep foreign keys so included relations still load when fields are narrowed. */
    private function foreignKeys(array $fields, array $columns): array
    {
        return array_values(array_filter(array_keys($columns), fn ($c) => str_ends_with($c, '_id')));
    }
}
