<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Franchise extends Model
{
    use HasFactory, LogsActivity;

    /** A normal franchise - real stock, raises purchase orders. */
    public const string TYPE_STANDARD = 'standard';

    /** Shelves treated as always full: nothing reserved or deducted, no purchase orders. */
    public const string TYPE_SUPER = 'super';

    /** The admin's own stock (exactly one). Real stock, but its orders are never blocked by it. */
    public const string TYPE_HEAD_OFFICE = 'head_office';

    protected $fillable = [
        'name', 'slug', 'type', 'gstin', 'drug_license_number', 'address', 'city',
        'state', 'pincode', 'latitude', 'longitude', 'phone', 'email',
        'commission_percentage', 'bank_account_name', 'bank_account_number',
        'bank_ifsc', 'status',
    ];

    protected $casts = [
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        // The platform's cut of this franchise's revenue, not the
        // franchise's own margin - see SettlementService, where
        // net_payable = gross_sales * (1 - commission_percentage / 100).
        'commission_percentage' => 'decimal:2',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty();
    }

    /**
     * Real franchises only - everything except the head office. Use this
     * wherever a list means "the franchise network" (pickers, settlements,
     * counts, the customer-facing store list); leave it off where the
     * head office is a legitimate fulfiller (order assignment, filters).
     */
    public function scopeOperational(Builder $query): Builder
    {
        return $query->where('type', '!=', self::TYPE_HEAD_OFFICE);
    }

    public static function headOffice(): self
    {
        return static::where('type', self::TYPE_HEAD_OFFICE)->firstOrFail();
    }

    public static function headOfficeId(): int
    {
        static $id = null;

        return $id ??= (int) static::where('type', self::TYPE_HEAD_OFFICE)->value('id');
    }

    public function isSuper(): bool
    {
        return $this->type === self::TYPE_SUPER;
    }

    public function isHeadOffice(): bool
    {
        return $this->type === self::TYPE_HEAD_OFFICE;
    }

    /** Whether this store's real stock limits what it can sell (only standard franchises). */
    public function isStockLimited(): bool
    {
        return $this->type === self::TYPE_STANDARD || $this->type === null;
    }

    /** Super franchises never restock; the head office and standard franchises do. */
    public function raisesPurchaseOrders(): bool
    {
        return ! $this->isSuper();
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_SUPER => 'Super franchise',
            self::TYPE_HEAD_OFFICE => 'Head office',
            default => 'Franchise',
        };
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function productPrices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function inventory(): HasMany
    {
        return $this->hasMany(Inventory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(FranchiseSettlement::class);
    }

    /** Delivery pincodes this franchise serves - orders to these are auto-assigned here. */
    public function servicePincodes(): HasMany
    {
        return $this->hasMany(FranchiseServicePincode::class)->orderBy('pincode');
    }

    /** Replaces the full set: anything not in $pincodes is removed, new ones are added. */
    public function syncServicePincodes(array $pincodes): void
    {
        $pincodes = collect($pincodes)->map(fn ($p) => trim((string) $p))->filter()->unique()->values();

        $this->servicePincodes()->whereNotIn('pincode', $pincodes)->delete();

        $existing = $this->servicePincodes()->pluck('pincode');
        $pincodes->diff($existing)->each(fn ($pincode) => $this->servicePincodes()->create(['pincode' => $pincode]));
    }
}
