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
        'user_id', 'order_id', 'franchise_id', 'address_id', 'order_requested_at',
        'file_path', 'verification_status', 'verified_by', 'verified_at', 'rejection_reason',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'order_requested_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty()->logExcept(['file_path']);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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
     * order request, or attached at checkout to an order it fulfils.
     */
    public function scopeHandledByFranchise(Builder $query, int $franchiseId): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('prescriptions.franchise_id', $franchiseId)
            ->orWhereHas('order', fn ($o) => $o->where('franchise_id', $franchiseId)));
    }

    /** Everything outside the admin's pool - routed to, or fulfilled by, some franchise. */
    public function scopeHandledByAnyFranchise(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->whereNotNull('prescriptions.franchise_id')
            ->orWhereHas('order', fn ($o) => $o->whereHas('franchise', fn ($f) => $f->where('type', '!=', Franchise::TYPE_HEAD_OFFICE))));
    }

    /** Waiting on its handler: a review, or (once approved) an order the customer asked for. */
    public function scopeNeedsAction(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q
            ->where('verification_status', 'pending')
            ->orWhere(fn ($r) => $r->where('verification_status', 'approved')->whereNull('order_id')->whereNotNull('order_requested_at')));
    }

    /** Whether a given franchise handles this one (routed to it, or attached to an order it fulfils). */
    public function isHandledByFranchise(int $franchiseId): bool
    {
        return (int) $this->franchise_id === $franchiseId
            || ($this->order_id !== null && (int) $this->order?->franchise_id === $franchiseId);
    }

    /** The admin's pool: not routed to any franchise, and not tied to a franchise-fulfilled order. */
    public function scopeHandledByAdmin(Builder $query): Builder
    {
        return $query->whereNull('prescriptions.franchise_id')
            ->where(fn ($q) => $q
                ->whereNull('prescriptions.order_id')
                ->orWhereHas('order', fn ($o) => $o->whereNull('franchise_id')->orWhereHas('franchise', fn ($f) => $f->where('type', Franchise::TYPE_HEAD_OFFICE))));
    }

    /** The customer can (re)request an order: not rejected, and no order made from it yet. */
    public function canRequestOrder(): bool
    {
        return $this->verification_status !== 'rejected' && $this->order_id === null;
    }

    /** An order can be created from it now: approved and not yet used. */
    public function isReadyForOrder(): bool
    {
        return $this->verification_status === 'approved' && $this->order_id === null;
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
