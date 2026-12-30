<?php

namespace App\Mcp\Support;

use App\Models\CartItem;
use App\Models\Inventory;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Generic create / update / delete for the "write" resources, through
 * Eloquent (so model events, casts and the activity log all run). Values
 * are checked against the live column types first.
 */
final class RecordWriter
{
    public static function create(string $resource, array $values): Model
    {
        $config = AdminResources::get($resource);

        if (! $config['create']) {
            throw new RuntimeException("New {$resource} can't be created directly".self::hint($resource).'.');
        }

        $model = AdminResources::model($resource);
        $values = self::clean($resource, $values);
        $values = self::defaults($resource, $model, $values);

        $model->forceFill($values)->save();

        return $model->fresh() ?? $model;
    }

    public static function update(string $resource, Model $record, array $values): Model
    {
        if (! AdminResources::get($resource)['write']) {
            throw new RuntimeException("{$resource} can't be edited directly".self::hint($resource).'.');
        }

        $values = self::clean($resource, $values);

        if ($values === []) {
            throw new RuntimeException('Nothing to change - give at least one writable field in "values".');
        }

        $record->forceFill($values)->save();

        return $record->fresh();
    }

    /** @return string what happened */
    public static function delete(string $resource, Model $record): string
    {
        if (! AdminResources::get($resource)['delete']) {
            throw new RuntimeException("{$resource} can't be deleted directly".self::hint($resource).'.');
        }

        // Same rule as the catalogue's Delete button: a product with order
        // or purchase history is only taken off the storefront.
        if ($record instanceof Product) {
            if ($record->orderItems()->exists() || $record->purchaseOrderItems()->exists() || $record->goodsReceiptItems()->exists()) {
                $record->update(['is_active' => false]);

                return "\"{$record->name}\" has order or purchase history, so it was taken off the storefront instead of deleted (set is_active true to restore).";
            }

            CartItem::where('product_id', $record->id)->delete();
            Inventory::where('product_id', $record->id)->delete();
        }

        $record->delete();

        return 'Deleted.';
    }

    private static function clean(string $resource, array $values): array
    {
        $columns = AdminResources::columns($resource);
        $writable = AdminResources::writableFields($resource);
        $clean = [];

        foreach ($values as $field => $value) {
            if (! isset($columns[$field])) {
                throw new RuntimeException("\"{$field}\" isn't a column of {$resource}.");
            }

            if (! in_array($field, $writable, true)) {
                throw new RuntimeException("\"{$field}\" can't be set on {$resource}".self::hint($resource).'.');
            }

            $clean[$field] = self::cast($field, $value, $columns[$field]);
        }

        return $clean;
    }

    private static function cast(string $field, mixed $value, array $column): mixed
    {
        if ($value === null || $value === '') {
            if (! $column['nullable'] && $value === null) {
                throw new RuntimeException("\"{$field}\" can't be empty.");
            }

            return $value === '' && $column['nullable'] ? null : $value;
        }

        if (isset($column['enum']) && ! in_array((string) $value, $column['enum'], true)) {
            throw new RuntimeException("\"{$field}\" must be one of: ".implode(', ', $column['enum']).'.');
        }

        return match (true) {
            in_array($column['type'], ['tinyint', 'boolean', 'bool'], true) => is_numeric($value) && ! in_array((string) $value, ['0', '1'], true)
                ? (int) $value
                : (filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? throw new RuntimeException("\"{$field}\" must be true or false.")),
            in_array($column['type'], ['int', 'bigint', 'smallint', 'mediumint', 'integer'], true) => is_numeric($value) && (int) $value == $value ? (int) $value : throw new RuntimeException("\"{$field}\" must be a whole number."),
            in_array($column['type'], ['decimal', 'float', 'double', 'numeric'], true) => is_numeric($value) ? $value : throw new RuntimeException("\"{$field}\" must be a number."),
            in_array($column['type'], ['date'], true) => self::date($field, $value)->toDateString(),
            in_array($column['type'], ['datetime', 'timestamp'], true) => self::date($field, $value)->toDateTimeString(),
            in_array($column['type'], ['json', 'longtext'], true) && is_array($value) => $value,
            default => is_scalar($value) ? (string) $value : json_encode($value),
        };
    }

    private static function date(string $field, mixed $value): Carbon
    {
        try {
            return Carbon::parse((string) $value);
        } catch (\Throwable) {
            throw new RuntimeException("\"{$field}\" isn't a valid date.");
        }
    }

    /** Fill in what the portal fills in for you (slugs). */
    private static function defaults(string $resource, Model $model, array $values): array
    {
        $columns = array_keys(AdminResources::columns($resource));

        if (in_array('slug', $columns, true) && empty($values['slug'])) {
            $source = $values['name'] ?? $values['title'] ?? null;

            if ($source) {
                $base = Str::slug($source) ?: Str::lower(Str::random(6));
                $slug = $base;
                $n = 1;
                while ($model->newQuery()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.++$n;
                }
                $values['slug'] = $slug;
            }
        }

        return $values;
    }

    private static function hint(string $resource): string
    {
        return match ($resource) {
            'orders' => ' - use change_order_status, assign_order_to_store, create_delivery_order or create_walk_in_sale',
            'inventory' => ' - use set_head_office_stock for head office stock; franchise stock changes through goods receipts and sales',
            'purchase_orders', 'purchase_order_items', 'goods_receipts', 'goods_receipt_items' => ' - use create_purchase_order, decide_purchase_order and receive_purchase_order_goods',
            'prescriptions', 'prescription_medicines' => ' - use review_prescription or move_prescription_to_admin',
            'franchise_settlements' => ' - use generate_settlements or release_settlement',
            'customers' => ' - create customers with create_customer',
            'staff' => ' - create staff with create_staff_user and change roles with set_user_role',
            'notifications' => ' - use send_customer_notification',
            'ad_campaigns' => ' - use marketing_campaign_action',
            default => '',
        };
    }
}
