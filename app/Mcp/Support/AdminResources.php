<?php

namespace App\Mcp\Support;

use App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

/**
 * Which tables Claude can browse, and which it may change directly.
 *
 * "write" resources can be created / updated / deleted with the generic
 * record tools. Everything that has rules around it - orders, stock,
 * payments, purchase orders, prescriptions, settlements - is read-only
 * here and changed only through its own tool (change_order_status,
 * set_head_office_stock, receive_purchase_order_goods, ...), so Claude
 * goes through exactly the same checks as the portal.
 */
final class AdminResources
{
    /** Never shown, never written. */
    public const HIDDEN = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
        'credentials', 'tokens', 'secret', 'access_token', 'refresh_token',
    ];

    /** Never written by the generic tools (set by the system). */
    public const SYSTEM = ['id', 'created_at', 'updated_at', 'deleted_at', 'email_verified_at', 'mobile_verified_at'];

    /**
     * @return array<string, array{model: class-string<Model>, about: string, write?: bool, create?: bool, delete?: bool, search?: array<int, string>, with?: array<int, string>, scope?: \Closure, readonly_fields?: array<int, string>}>
     */
    public static function all(): array
    {
        return [
            // Catalogue
            'products' => ['model' => Models\Product::class, 'about' => 'Catalogue products. Default (all-store) prices are in product_prices with franchise_id null - use set_product_price to change a price.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['name', 'barcode', 'manufacturer', 'salt_composition'], 'with' => ['brand', 'category', 'prices']],
            'product_prices' => ['model' => Models\ProductPrice::class, 'about' => 'Prices per product: franchise_id null = default price, otherwise that franchise\'s override. Prefer set_product_price.', 'write' => true, 'create' => true, 'delete' => true, 'with' => ['product', 'franchise']],
            'brands' => ['model' => Models\Brand::class, 'about' => 'Product brands.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['name']],
            'categories' => ['model' => Models\Category::class, 'about' => 'Product categories (parent_id for sub-categories).', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['name'], 'with' => ['parent']],
            'coupons' => ['model' => Models\Coupon::class, 'about' => 'Discount coupons.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['code']],
            'home_banners' => ['model' => Models\HomeBanner::class, 'about' => 'App / website home banners.', 'write' => true, 'create' => true, 'delete' => true, 'with' => ['coupon']],
            'health_articles' => ['model' => Models\HealthArticle::class, 'about' => 'Health articles shown in the app.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['title']],

            // Stores and suppliers
            'franchises' => ['model' => Models\Franchise::class, 'about' => 'Stores. type: standard | super (always stocked) | head_office (the admin\'s own stock).', 'write' => true, 'create' => true, 'search' => ['name', 'city', 'pincode'], 'with' => ['servicePincodes'], 'readonly_fields' => ['type']],
            'franchise_service_pincodes' => ['model' => Models\FranchiseServicePincode::class, 'about' => 'Delivery pincodes each franchise serves (orders are auto-assigned by these).', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['pincode'], 'with' => ['franchise']],
            'suppliers' => ['model' => Models\Supplier::class, 'about' => 'Suppliers. is_super = supplies the head office.', 'write' => true, 'create' => true, 'search' => ['name', 'gstin', 'phone']],

            // People
            'customers' => ['model' => Models\User::class, 'about' => 'Customer accounts (users with the Customer role). Create with create_customer.', 'write' => true, 'search' => ['name', 'mobile', 'email'], 'with' => ['addresses', 'wallet'], 'scope' => fn (Builder $q) => $q->whereHas('roles', fn ($r) => $r->where('name', 'Customer')), 'readonly_fields' => ['franchise_id', 'two_factor_enabled']],
            'staff' => ['model' => Models\User::class, 'about' => 'Staff and admin accounts (every non-customer role). Create with create_staff_user, change roles with set_user_role.', 'write' => true, 'search' => ['name', 'mobile', 'email'], 'with' => ['franchise', 'roles'], 'scope' => fn (Builder $q) => $q->whereHas('roles', fn ($r) => $r->where('name', '!=', 'Customer'))],
            'addresses' => ['model' => Models\Address::class, 'about' => 'Customer delivery addresses.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['line1', 'city', 'pincode'], 'with' => ['user']],
            'support_queries' => ['model' => Models\SupportQuery::class, 'about' => 'Customer support queries.', 'write' => true, 'search' => ['subject', 'message'], 'with' => ['user']],

            // Healthcare
            'lab_test_categories' => ['model' => Models\LabTestCategory::class, 'about' => 'Lab test categories.', 'write' => true, 'create' => true, 'delete' => true, 'search' => ['name']],
            'lab_tests' => ['model' => Models\LabTest::class, 'about' => 'Lab tests.', 'write' => true, 'create' => true, 'search' => ['name'], 'with' => ['category']],
            'lab_centers' => ['model' => Models\LabCenter::class, 'about' => 'Lab centres.', 'write' => true, 'create' => true, 'search' => ['name', 'city', 'pincode'], 'with' => ['franchise']],
            'lab_test_blocked_dates' => ['model' => Models\LabTestBlockedDate::class, 'about' => 'Dates lab tests can\'t be booked.', 'write' => true, 'create' => true, 'delete' => true],
            'lab_test_bookings' => ['model' => Models\LabTestBooking::class, 'about' => 'Lab test bookings.', 'write' => true, 'with' => ['labTest', 'labCenter', 'user', 'order']],
            'departments' => ['model' => Models\Department::class, 'about' => 'Doctor departments.', 'write' => true, 'create' => true, 'search' => ['name']],
            'hospitals' => ['model' => Models\Hospital::class, 'about' => 'Hospitals.', 'write' => true, 'create' => true, 'search' => ['name', 'city']],
            'doctors' => ['model' => Models\Doctor::class, 'about' => 'Doctors.', 'write' => true, 'create' => true, 'search' => ['name'], 'with' => ['department', 'hospitals']],
            'appointment_bookings' => ['model' => Models\AppointmentBooking::class, 'about' => 'Doctor appointment bookings.', 'write' => true, 'with' => ['doctor', 'hospital', 'user', 'order']],

            // Read-only: change through their own tools
            'orders' => ['model' => Models\Order::class, 'about' => 'All orders (app, website, phone and POS). fulfillment_type: delivery | pickup | pos. Change with change_order_status / assign_order_to_store; create with create_delivery_order / create_walk_in_sale.', 'search' => ['walk_in_customer_name', 'walk_in_customer_phone'], 'with' => ['user', 'creator', 'franchise', 'address', 'items', 'payments', 'invoice', 'deliveryAssignments']],
            'order_items' => ['model' => Models\OrderItem::class, 'about' => 'Order lines.', 'with' => ['order', 'product', 'batches']],
            'customer_payments' => ['model' => Models\CustomerPayment::class, 'about' => 'Customer payments (gateway "cod" = cash on delivery, marked success on delivery).', 'with' => ['order', 'refunds']],
            'refunds' => ['model' => Models\Refund::class, 'about' => 'Refunds.', 'with' => ['payment', 'orderItem']],
            'invoices' => ['model' => Models\Invoice::class, 'about' => 'GST invoices.', 'search' => ['invoice_number'], 'with' => ['order']],
            'delivery_assignments' => ['model' => Models\DeliveryAssignment::class, 'about' => 'Delivery agent assignments.', 'with' => ['order', 'deliveryAgent']],
            'inventory' => ['model' => Models\Inventory::class, 'about' => 'Stock batches per store (quantity, reserved_quantity, expiry). Franchise stock only changes through goods receipts and sales; head office stock with set_head_office_stock.', 'search' => ['batch_no'], 'with' => ['product', 'franchise']],
            'purchase_orders' => ['model' => Models\PurchaseOrder::class, 'about' => 'Purchase orders to suppliers. Use create_purchase_order / decide_purchase_order / receive_purchase_order_goods.', 'with' => ['supplier', 'franchise', 'items', 'goodsReceipts']],
            'purchase_order_items' => ['model' => Models\PurchaseOrderItem::class, 'about' => 'Purchase order lines.', 'with' => ['product', 'purchaseOrder']],
            'goods_receipts' => ['model' => Models\GoodsReceipt::class, 'about' => 'Goods received against purchase orders.', 'with' => ['purchaseOrder', 'items']],
            'goods_receipt_items' => ['model' => Models\GoodsReceiptItem::class, 'about' => 'Goods receipt lines.', 'with' => ['product', 'goodsReceipt']],
            'supplier_invoices' => ['model' => Models\SupplierInvoice::class, 'about' => 'Supplier invoices.', 'search' => ['invoice_number'], 'with' => ['supplier', 'purchaseOrder', 'payments']],
            'supplier_payments' => ['model' => Models\SupplierPayment::class, 'about' => 'Payments to suppliers.', 'with' => ['supplier', 'invoice']],
            'franchise_settlements' => ['model' => Models\FranchiseSettlement::class, 'about' => 'Franchise payouts. Use generate_settlements / release_settlement.', 'with' => ['franchise']],
            'prescriptions' => ['model' => Models\Prescription::class, 'about' => 'Uploaded prescriptions. franchise_id null = in the admin queue. order_request_pending = the customer is waiting for an order; order_request_count = how often they have asked. One prescription can have many orders (orders.prescription_id); order_id is the latest. Use review_prescription / move_prescription_to_admin.', 'with' => ['user', 'franchise', 'medicines', 'order', 'orders', 'address']],
            'prescription_medicines' => ['model' => Models\PrescriptionMedicine::class, 'about' => 'Medicines transcribed from prescriptions.'],
            'wallets' => ['model' => Models\Wallet::class, 'about' => 'Customer wallets.', 'with' => ['user']],
            'wallet_transactions' => ['model' => Models\WalletTransaction::class, 'about' => 'Wallet credits and debits.', 'with' => ['wallet', 'order']],
            'notifications' => ['model' => Models\Notification::class, 'about' => 'In-app notifications. Send with send_customer_notification.', 'with' => ['user']],
            'carts' => ['model' => Models\Cart::class, 'about' => 'Open carts.', 'with' => ['user', 'items']],
            'cart_items' => ['model' => Models\CartItem::class, 'about' => 'Cart lines.', 'with' => ['product']],
            'product_views' => ['model' => Models\ProductView::class, 'about' => 'Product page views.', 'with' => ['product']],
            'health_profiles' => ['model' => Models\HealthProfile::class, 'about' => 'Customer health profiles (sensitive).', 'with' => ['user']],
            'health_records' => ['model' => Models\HealthRecord::class, 'about' => 'Customer health records (sensitive).', 'with' => ['user']],
            'vitals' => ['model' => Models\Vital::class, 'about' => 'Customer vitals (sensitive).', 'with' => ['user']],
            'medicine_reminders' => ['model' => Models\MedicineReminder::class, 'about' => 'Medicine reminders.', 'with' => ['user']],
            'ad_campaigns' => ['model' => Models\AdCampaign::class, 'about' => 'Google / Facebook ad campaigns. Act on them with marketing_campaign_action.', 'search' => ['name'], 'with' => ['category']],
            'catalogue_uploads' => ['model' => Models\CatalogueUpload::class, 'about' => 'Product / stock sheet uploads and their results.'],
            'audit_log' => ['model' => Activity::class, 'about' => 'Activity log of changes made in the system (who changed what).', 'search' => ['description', 'log_name']],
            'claude_audit_log' => ['model' => Models\McpAuditLog::class, 'about' => 'Every tool call made through this connector.', 'search' => ['tool']],
        ];
    }

    /** @return array{model: class-string<Model>, about: string, write: bool, create: bool, delete: bool, search: array, with: array, scope: ?\Closure, readonly_fields: array} */
    public static function get(string $name): array
    {
        $resource = self::all()[$name] ?? null;

        if (! $resource) {
            throw new RuntimeException("Unknown resource \"{$name}\". Call describe_admin_data to see the list.");
        }

        return $resource + ['write' => false, 'create' => false, 'delete' => false, 'search' => [], 'with' => [], 'scope' => null, 'readonly_fields' => []];
    }

    public static function query(string $name): Builder
    {
        $resource = self::get($name);
        $query = $resource['model']::query();

        return $resource['scope'] ? ($resource['scope'])($query) : $query;
    }

    public static function model(string $name): Model
    {
        return new (self::get($name)['model']);
    }

    /**
     * Column name => type info, from the live database.
     *
     * @return array<string, array{type: string, nullable: bool, enum?: array<int, string>}>
     */
    public static function columns(string $name): array
    {
        $model = self::model($name);
        $hidden = array_merge(self::HIDDEN, $model->getHidden());

        static $cache = [];
        $table = $model->getTable();

        $cache[$table] ??= collect(Schema::getColumns($table))
            ->mapWithKeys(function (array $column) {
                $info = ['type' => $column['type_name'], 'nullable' => (bool) $column['nullable']];

                if (str_starts_with(strtolower((string) $column['type']), 'enum(')) {
                    preg_match_all("/'((?:[^']|'')*)'/", $column['type'], $m);
                    $info['enum'] = $m[1];
                }

                return [$column['name'] => $info];
            })
            ->all();

        return array_diff_key($cache[$table], array_flip($hidden));
    }

    /** Fields the generic tools may set on this resource. */
    public static function writableFields(string $name): array
    {
        $resource = self::get($name);
        $columns = array_keys(self::columns($name));

        return array_values(array_diff($columns, self::SYSTEM, self::HIDDEN, $resource['readonly_fields']));
    }

    /** A record as Claude sees it: hidden fields gone, dates as strings. */
    public static function present(Model $record, int $textLimit = 0): array
    {
        $data = $record->toArray();

        array_walk_recursive($data, function (&$value, $key) use ($textLimit) {
            if (is_string($key) && in_array($key, self::HIDDEN, true)) {
                $value = '[hidden]';
            } elseif ($textLimit > 0 && is_string($value) && mb_strlen($value) > $textLimit) {
                $value = mb_substr($value, 0, $textLimit).'... (truncated - get_record shows it all)';
            }
        });

        return $data;
    }
}
