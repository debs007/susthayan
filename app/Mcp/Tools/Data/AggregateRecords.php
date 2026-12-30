<?php

namespace App\Mcp\Tools\Data;

use App\Mcp\Support\AdminResources;
use App\Mcp\Support\RecordFilters;
use App\Mcp\Tools\AdminTool;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use RuntimeException;

#[IsReadOnly]
#[Description('Counts or totals records of one resource, optionally grouped - e.g. revenue (sum of total_amount) of delivered orders by franchise_id, orders per day, products per brand_id. Same filters as list_records. For anything more complex use run_sql_query.')]
class AggregateRecords extends AdminTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'resource' => $schema->string()->required(),
            'metric' => $schema->string()->enum(['count', 'sum', 'avg', 'min', 'max'])->required(),
            'field' => $schema->string()->description('Column for sum / avg / min / max.'),
            'filters' => RecordFilters::schema($schema),
            'group_by' => $schema->string()->description('Optional column to group by.'),
            'period' => $schema->string()->enum(['day', 'week', 'month', 'year'])->description('With group_by on a date column: bucket by this period.'),
            'limit' => $schema->integer()->description('Max groups, default 50, up to 500.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $resource = (string) $request->get('resource');
        $columns = AdminResources::columns($resource);
        $metric = (string) $request->get('metric');
        $field = $request->get('field');

        if ($metric !== 'count' && (! $field || ! isset($columns[$field]))) {
            throw new RuntimeException("\"{$metric}\" needs a field that's a column of {$resource}.");
        }

        $query = RecordFilters::apply(AdminResources::query($resource), $resource, (array) $request->get('filters', []));
        $table = $query->getModel()->getTable();
        $value = $metric === 'count' ? 'COUNT(*)' : strtoupper($metric).'('.$table.'.'.$field.')';

        $groupBy = $request->get('group_by');

        if (! $groupBy) {
            return $this->json(['resource' => $resource, 'metric' => $metric, 'field' => $field, 'value' => $query->toBase()->selectRaw($value.' as value')->value('value')]);
        }

        if (! isset($columns[$groupBy])) {
            throw new RuntimeException("Can't group by \"{$groupBy}\" - not a column of {$resource}.");
        }

        $column = $table.'.'.$groupBy;
        $bucket = match ($request->get('period')) {
            'day' => "DATE({$column})",
            'week' => "DATE_FORMAT({$column}, '%x-W%v')",
            'month' => "DATE_FORMAT({$column}, '%Y-%m')",
            'year' => "YEAR({$column})",
            default => $column,
        };

        $rows = $query->toBase()
            ->selectRaw("{$bucket} as `group`, {$value} as value")
            ->groupBy(DB::raw($bucket))
            ->orderByRaw($request->get('period') ? '`group`' : 'value desc')
            ->limit(max(1, min(500, (int) ($request->get('limit') ?: 50))))
            ->get();

        return $this->json(['resource' => $resource, 'metric' => $metric, 'field' => $field, 'group_by' => $groupBy, 'period' => $request->get('period'), 'groups' => $rows]);
    }
}
