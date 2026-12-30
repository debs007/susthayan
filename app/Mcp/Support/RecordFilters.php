<?php

namespace App\Mcp\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use RuntimeException;

/** The filter language shared by list_records and aggregate_records. */
final class RecordFilters
{
    public const OPERATORS = ['=', '!=', '>', '>=', '<', '<=', 'like', 'in', 'not_in', 'null', 'not_null', 'between'];

    public static function schema(JsonSchema $schema)
    {
        return $schema->array()
            ->items($schema->object([
                'field' => $schema->string()->description('Column name (see describe_admin_data).')->required(),
                'op' => $schema->string()->enum(self::OPERATORS)->description('Comparison. "like" matches anywhere in the text; "in"/"not_in" and "between" take an array value.')->required(),
                'value' => $schema->anyOf([$schema->string(), $schema->number(), $schema->boolean(), $schema->array()])->description('Value to compare with (omit for null / not_null).'),
            ]))
            ->description('All filters must match (AND). Dates as YYYY-MM-DD or YYYY-MM-DD HH:MM:SS.');
    }

    public static function apply(Builder $query, string $resource, array $filters, ?string $search = null): Builder
    {
        $columns = AdminResources::columns($resource);
        $table = $query->getModel()->getTable();

        foreach ($filters as $i => $filter) {
            $field = (string) ($filter['field'] ?? '');
            $op = (string) ($filter['op'] ?? '=');
            $value = $filter['value'] ?? null;

            if (! isset($columns[$field])) {
                throw new RuntimeException("Filter #".($i + 1).": \"{$field}\" isn't a column of {$resource}.");
            }

            if (! in_array($op, self::OPERATORS, true)) {
                throw new RuntimeException("Filter #".($i + 1).": unknown operator \"{$op}\".");
            }

            $column = $table.'.'.$field;

            match ($op) {
                'null' => $query->whereNull($column),
                'not_null' => $query->whereNotNull($column),
                'in' => $query->whereIn($column, (array) $value),
                'not_in' => $query->whereNotIn($column, (array) $value),
                'between' => count((array) $value) === 2
                    ? $query->whereBetween($column, array_values((array) $value))
                    : throw new RuntimeException("Filter #".($i + 1).": between needs [from, to]."),
                'like' => $query->where($column, 'like', '%'.$value.'%'),
                default => $query->where($column, $op, is_bool($value) ? (int) $value : $value),
            };
        }

        $search = trim((string) $search);
        $searchable = array_intersect(AdminResources::get($resource)['search'], array_keys($columns));

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search, $searchable, $table) {
                if (ctype_digit($search)) {
                    $q->orWhere($table.'.id', (int) $search);
                }
                foreach ($searchable as $col) {
                    $q->orWhere($table.'.'.$col, 'like', '%'.$search.'%');
                }
            });
        }

        return $query;
    }

    /** @return array<int, string> */
    public static function relations(string $resource, mixed $with): array
    {
        $allowed = AdminResources::get($resource)['with'];
        $with = array_values(array_filter((array) $with));
        $bad = array_diff($with, $allowed);

        if ($bad) {
            throw new RuntimeException('Can\'t include '.implode(', ', $bad).' on '.$resource.'. Available: '.($allowed ? implode(', ', $allowed) : 'none').'.');
        }

        return $with;
    }
}
