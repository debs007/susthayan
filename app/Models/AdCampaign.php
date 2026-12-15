<?php

namespace App\Models;

use App\Services\Reporting\SalesAnalyticsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * An ad campaign built in admin and launched on Meta or Google. Every
 * campaign's landing link carries utm_campaign = its own key, so website
 * orders it brings in can be counted (orders.utm_campaign).
 */
class AdCampaign extends Model
{
    public const array PLATFORMS = ['meta' => 'Facebook & Instagram', 'google' => 'Google Search'];

    public const array STATUSES = [
        'draft' => 'Draft',
        'paused' => 'Ready - paused',
        'active' => 'Live',
        'failed' => 'Needs attention',
        'removed' => 'Removed',
    ];

    protected $fillable = [
        'platform', 'name', 'status', 'category_id', 'landing_url', 'utm_campaign',
        'areas', 'geo_targets', 'daily_budget', 'starts_on', 'ends_on',
        'headline', 'primary_text', 'description', 'image_path',
        'headlines', 'descriptions', 'keywords', 'remote',
        'spend', 'impressions', 'clicks', 'stats_synced_at', 'last_error',
        'launched_at', 'created_by',
    ];

    protected $casts = [
        'areas' => 'array',
        'geo_targets' => 'array',
        'headlines' => 'array',
        'descriptions' => 'array',
        'keywords' => 'array',
        'remote' => 'array',
        'daily_budget' => 'decimal:2',
        'spend' => 'decimal:2',
        'starts_on' => 'date',
        'ends_on' => 'date',
        'stats_synced_at' => 'datetime',
        'launched_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Website orders that arrived through this campaign's link. */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'utm_campaign', 'utm_campaign');
    }

    /** Orders that count as sales (paid, not cancelled or refunded) - same rule as Analytics. */
    public function soldOrders(): HasMany
    {
        return $this->orders()->whereIn('status', SalesAnalyticsService::SOLD_STATUSES);
    }

    public function platformLabel(): string
    {
        return self::PLATFORMS[$this->platform] ?? ucfirst($this->platform);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function isPublished(): bool
    {
        return filled($this->remote['campaign_id'] ?? null);
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** The landing link exactly as the ad uses it - with the tracking tags. */
    public function trackedUrl(): string
    {
        $separator = str_contains($this->landing_url, '?') ? '&' : '?';

        return $this->landing_url.$separator.http_build_query([
            'utm_source' => $this->platform === 'meta' ? 'facebook' : 'google',
            'utm_medium' => 'paid',
            'utm_campaign' => $this->utm_campaign,
        ]);
    }

    public function ctr(): ?float
    {
        return $this->impressions > 0 ? round($this->clicks / $this->impressions * 100, 2) : null;
    }

    public function cpc(): ?float
    {
        return $this->clicks > 0 ? round((float) $this->spend / $this->clicks, 2) : null;
    }
}
