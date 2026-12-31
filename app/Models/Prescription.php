<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Prescription extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id', 'order_id', 'franchise_id', 'address_id',
        'order_requested_at', 'order_request_pending', 'order_request_count',
        'file_path', 'verification_status', 'verified_by', 'verified_at', 'rejection_reason',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'order_requested_at' => 'datetime',
        'order_request_pending' => 'boolean',
        'order_request_count' => 'integer',
    ];

    // Same defaults as the columns, so a just-created prescription reads
    // right without a refresh.
    protected $attributes = [
        'order_request_pending' => false,
        'order_request_count' => 0,
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty()->logExcept(['file_path']);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The latest order made from it - see orders() for all of them. */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** Every order made from it. There's no limit: it can be ordered from again without a new upload. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Who handles it: the franchise serving the delivery pincode, or null = the admin. */
    public function franchise(): BelongsTo
    {
        return $this->belongsTo(Franchise::class);
    }

    /** Where the customer asked the order to be delivered. */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Prescriptions a franchise handles: routed to it by the customer's
     * order request, or used for an order it fulfils.
     */
    public function scopeHandledByFranchise(Builder $query, int $franchiseId): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('prescriptions.franchise_id', $franchiseId)
            ->orWhereHas('orders', fn ($o) => $o->where('franchise_id', $franchiseId)));
    }

    /**
     * The admin's pool: not routed to any franchise, and not simply the
     * record behind a franchise-fulfilled order. A new request nobody
     * serves lands here even if a franchise fulfilled an earlier order.
     */
    public function scopeHandledByAdmin(Builder $query): Builder
    {
        return $query->whereNull('prescriptions.franchise_id')
            ->where(fn ($q) => $q
                ->where('prescriptions.order_request_pending', true)
                ->orWhereNull('prescriptions.order_id')
                ->orWhereHas('order', fn ($o) => $o->whereNull('franchise_id')->orWhereHas('franchise', fn ($f) => $f->where('type', Franchise::TYPE_HEAD_OFFICE))));
    }

    /** Everything outside the admin's pool - routed to, or fulfilled by, some franchise. */
    public function scopeHandledByAnyFranchise(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNotNull('prescriptions.franchise_id')
            ->orWhere(fn ($r) => $r
                ->where('prescriptions.order_request_pending', false)
                ->whereHas('order', fn ($o) => $o->whereHas('franchise', fn ($f) => $f->where('type', '!=', Franchise::TYPE_HEAD_OFFICE)))));
    }

    /**
     * Waiting on its handler: a review, or (once approved) an order the
     * customer has asked for - the first time or again.
     *
     * With $franchiseId, only requests routed to that store count: having
     * fulfilled an earlier order doesn't make a request sent elsewhere
     * theirs.
     */
    public function scopeNeedsAction(Builder $query, ?int $franchiseId = null): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('verification_status', 'pending')
            ->orWhere(fn ($r) => $r
                ->where('verification_status', 'approved')
                ->where('order_request_pending', true)
                ->when($franchiseId, fn ($f) => $f->where('prescriptions.franchise_id', $franchiseId))));
    }

    /** Whether a given franchise handles this one (routed to it, or used for an order it fulfils). */
    public function isHandledByFranchise(int $franchiseId): bool
    {
        return (int) $this->franchise_id === $franchiseId
            || $this->orders()->where('franchise_id', $franchiseId)->exists();
    }

    /** The customer can request an order - as often as they like, unless it was rejected. */
    public function canRequestOrder(): bool
    {
        return $this->verification_status !== 'rejected';
    }

    /** The admin can create an order from it: any approved prescription, requested or not, any number of times. */
    public function isReadyForAdminOrder(): bool
    {
        return $this->verification_status === 'approved';
    }

    /** A franchise can: approved, routed to it, and the customer is waiting for an order. */
    public function isReadyForFranchiseOrder(int $franchiseId): bool
    {
        return $this->verification_status === 'approved'
            && $this->order_request_pending
            && (int) $this->franchise_id === $franchiseId;
    }

    /** Record an order made from it, which answers whatever request was open. */
    public function markOrdered(Order $order): void
    {
        $order->update(['prescription_id' => $this->id]);
        $this->update(['order_id' => $order->id, 'order_request_pending' => false]);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(PrescriptionMedicine::class);
    }
}
