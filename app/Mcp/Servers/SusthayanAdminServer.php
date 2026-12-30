<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\Catalog\SetHeadOfficeStock;
use App\Mcp\Tools\Catalog\SetProductPrice;
use App\Mcp\Tools\Customers\CreateCustomer;
use App\Mcp\Tools\Customers\FindCustomer;
use App\Mcp\Tools\Data\AggregateRecords;
use App\Mcp\Tools\Data\CreateRecord;
use App\Mcp\Tools\Data\DeleteRecord;
use App\Mcp\Tools\Data\DescribeAdminData;
use App\Mcp\Tools\Data\GetRecord;
use App\Mcp\Tools\Data\ListRecords;
use App\Mcp\Tools\Data\RunSqlQuery;
use App\Mcp\Tools\Data\UpdateRecord;
use App\Mcp\Tools\Finance\FinanceReport;
use App\Mcp\Tools\Finance\GenerateSettlements;
use App\Mcp\Tools\Finance\ReleaseSettlement;
use App\Mcp\Tools\Finance\SalesAnalytics;
use App\Mcp\Tools\Marketing\MarketingCampaignAction;
use App\Mcp\Tools\Orders\AssignOrderToStore;
use App\Mcp\Tools\Orders\ChangeOrderStatus;
use App\Mcp\Tools\Orders\CheckStock;
use App\Mcp\Tools\Orders\CreateDeliveryOrder;
use App\Mcp\Tools\Orders\CreateWalkInSale;
use App\Mcp\Tools\People\CreateStaffUser;
use App\Mcp\Tools\People\SendCustomerNotification;
use App\Mcp\Tools\People\SetUserRole;
use App\Mcp\Tools\Prescriptions\MovePrescriptionToAdmin;
use App\Mcp\Tools\Prescriptions\ReviewPrescription;
use App\Mcp\Tools\Purchasing\CreatePurchaseOrder;
use App\Mcp\Tools\Purchasing\DecidePurchaseOrder;
use App\Mcp\Tools\Purchasing\ReceivePurchaseOrderGoods;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Susthayan Admin')]
#[Version('1.0.0')]
#[Instructions(<<<'TEXT'
You are connected to the Susthayan pharmacy franchise platform as a Super Admin, with full access to the admin system: catalogue and prices, head office stock, every franchise, customers, orders (app, website, phone and walk-in POS), prescriptions, purchasing, settlements, reports, analytics, staff and marketing.

How the business works:
- Stores are franchises. type "head_office" is the admin's own store and stock; "super" franchises are always stocked; "standard" franchises sell only what they have.
- Customer orders are routed to the franchise serving the delivery pincode (franchise_service_pincodes). Stock is reserved when an order is assigned, deducted when it leaves the store, and revenue is recognised on delivery / pickup. POS (walk-in) sales are final at once.
- Customers are keyed by 10-digit mobile number. Money is INR; times are Asia/Kolkata.

How to work:
- Start with describe_admin_data to learn what exists, then list_records / get_record / aggregate_records, or run_sql_query for complex reports.
- Change data through the purpose-built tools (create_delivery_order, change_order_status, set_product_price, set_head_office_stock, review_prescription, create_purchase_order, ...). Generic create/update/delete only works for simple reference data.
- Before anything that can't be undone or that costs money (deleting, payouts, role changes, ad spend, cancelling orders, bulk changes), say exactly what you'll do and get the user's go-ahead. Several tools require confirm: true for this.
- Every call is recorded in the Claude audit log, and data changes also appear in the system's activity log.
TEXT)]
class SusthayanAdminServer extends Server
{
    /** All tools in one tools/list page. */
    public int $defaultPaginationLength = 50;

    protected array $tools = [
        // Understand and read anything
        DescribeAdminData::class,
        ListRecords::class,
        GetRecord::class,
        AggregateRecords::class,
        RunSqlQuery::class,
        SalesAnalytics::class,
        FinanceReport::class,
        CheckStock::class,
        FindCustomer::class,

        // Customers and orders
        CreateCustomer::class,
        CreateDeliveryOrder::class,
        CreateWalkInSale::class,
        ChangeOrderStatus::class,
        AssignOrderToStore::class,

        // Catalogue and stock
        SetProductPrice::class,
        SetHeadOfficeStock::class,

        // Prescriptions
        ReviewPrescription::class,
        MovePrescriptionToAdmin::class,

        // Purchasing
        CreatePurchaseOrder::class,
        DecidePurchaseOrder::class,
        ReceivePurchaseOrderGoods::class,

        // Finance
        GenerateSettlements::class,
        ReleaseSettlement::class,

        // People and messages
        CreateStaffUser::class,
        SetUserRole::class,
        SendCustomerNotification::class,

        // Marketing
        MarketingCampaignAction::class,

        // Generic writes for reference data
        CreateRecord::class,
        UpdateRecord::class,
        DeleteRecord::class,
    ];
}
