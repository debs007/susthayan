<?php

namespace App\Services\Marketing;

use App\Models\AdCampaign;
use App\Models\MarketingConnection;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Turns an AdCampaign into a Facebook/Instagram traffic campaign:
 * campaign → ad set (areas, budget, 18+) → image → creative → ad, all
 * created paused. If any step fails, what was created is deleted again.
 */
class MetaAdsPublisher
{
    public function __construct(private readonly MetaClient $client) {}

    public static function make(): self
    {
        return new self(MetaClient::make());
    }

    private function account(): string
    {
        $id = $this->client->connection()->setting('ad_account_id');
        if (! $id) {
            throw new MarketingApiException('Pick a Facebook ad account in Marketing → Connections (step 3) first.');
        }

        return $id;
    }

    /** @return array<int, array{input: string, matched: ?string, key: ?string, type: ?string}> */
    public function resolveAreas(AdCampaign $campaign): array
    {
        $cityCache = [];

        return collect($campaign->areas ?? [])->map(function ($a) use (&$cityCache) {
            $hit = $a['type'] === 'pincode' ? $this->client->findLocation($a['value'], 'zip') : null;
            $city = $a['type'] === 'city' ? $a['value'] : ($a['city'] ?? null);
            if (! $hit && $city) {
                $hit = $cityCache[$city] ??= $this->client->findLocation($city, 'city');
            }

            return [
                'input' => $a['value'].(! empty($a['city']) && $a['type'] === 'pincode' ? ' ('.$a['city'].')' : ''),
                'matched' => $hit ? $hit['name'].' · '.($hit['type'] === 'zip' ? 'pincode' : 'city') : null,
                'key' => $hit['key'] ?? null,
                'type' => $hit['type'] ?? null,
            ];
        })->values()->all();
    }

    public function targeting(array $geo): array
    {
        $zips = collect($geo)->where('type', 'zip')->pluck('key')->unique()->map(fn ($k) => ['key' => $k])->values()->all();
        $cities = collect($geo)->where('type', 'city')->pluck('key')->unique()->map(fn ($k) => ['key' => $k])->values()->all();

        if (! $zips && ! $cities) {
            throw new MarketingApiException('Facebook couldn\'t match any of the areas to a place it can target. Try adding the city names.');
        }

        return [
            'geo_locations' => array_filter([
                'zips' => $zips,
                'cities' => $cities,
                // People who live in or were recently in the area.
                'location_types' => ['home', 'recent'],
            ]),
            // Online pharmacy ads can't be shown to under-18s.
            'age_min' => 18,
            // Keep to exactly these areas/ages - no automatic audience expansion.
            'targeting_automation' => ['advantage_audience' => 0],
        ];
    }

    /** @return array{remote: array, geo: array} */
    public function publish(AdCampaign $campaign): array
    {
        $account = $this->account();
        $pageId = $this->client->connection()->setting('page_id');
        if (! $pageId) {
            throw new MarketingApiException('Pick the Facebook Page your ads run as in Marketing → Connections (step 3).');
        }
        if (! $campaign->image_path || ! Storage::disk('public')->exists($campaign->image_path)) {
            throw new MarketingApiException('This campaign needs an image for Facebook - edit it and upload one.');
        }

        $geo = $this->resolveAreas($campaign);
        $targeting = $this->targeting($geo);
        $remote = ['account' => $account];

        try {
            $remote['campaign_id'] = $this->client->post($account.'/campaigns', [
                'name' => $campaign->name.' · '.$campaign->utm_campaign,
                'objective' => 'OUTCOME_TRAFFIC',
                'status' => 'PAUSED',
                'special_ad_categories' => [],
                // Budget is set on the ad set, so this must be stated (v24+).
                'is_adset_budget_sharing_enabled' => false,
            ])['id'];

            $adSet = [
                'name' => $campaign->name,
                'campaign_id' => $remote['campaign_id'],
                // Meta takes budgets in the currency's smallest unit (paise).
                'daily_budget' => (int) round((float) $campaign->daily_budget * 100),
                'billing_event' => 'IMPRESSIONS',
                'optimization_goal' => 'LINK_CLICKS',
                'bid_strategy' => 'LOWEST_COST_WITHOUT_CAP',
                'destination_type' => 'WEBSITE',
                'targeting' => $targeting,
                'status' => 'PAUSED',
            ];
            // Starting today = start as soon as it goes live.
            if ($campaign->starts_on->isFuture()) {
                $adSet['start_time'] = $campaign->starts_on->copy()->startOfDay()->toIso8601String();
            }
            if ($campaign->ends_on) {
                $adSet['end_time'] = $campaign->ends_on->copy()->endOfDay()->toIso8601String();
            }
            $remote['adset_id'] = $this->client->post($account.'/adsets', $adSet)['id'];

            $imageHash = $this->client->uploadImage($account, Storage::disk('public')->path($campaign->image_path));

            $link = $campaign->trackedUrl();
            $remote['creative_id'] = $this->client->post($account.'/adcreatives', [
                'name' => $campaign->name,
                'object_story_spec' => [
                    'page_id' => $pageId,
                    'link_data' => array_filter([
                        'link' => $link,
                        'message' => $campaign->primary_text,
                        'name' => $campaign->headline,
                        'description' => $campaign->description,
                        'image_hash' => $imageHash,
                        'call_to_action' => ['type' => 'SHOP_NOW', 'value' => ['link' => $link]],
                    ]),
                ],
            ])['id'];

            $remote['ad_id'] = $this->client->post($account.'/ads', [
                'name' => $campaign->name,
                'adset_id' => $remote['adset_id'],
                'creative' => ['creative_id' => $remote['creative_id']],
                'status' => 'PAUSED',
            ])['id'];
        } catch (Throwable $e) {
            // Don't leave a half-built campaign behind on Facebook.
            if (! empty($remote['campaign_id'])) {
                rescue(fn () => $this->client->delete($remote['campaign_id']), null, false);
            }
            throw $e;
        }

        return ['remote' => $remote, 'geo' => $geo];
    }

    public function setStatus(AdCampaign $campaign, bool $live): void
    {
        $status = $live ? 'ACTIVE' : 'PAUSED';
        $r = $campaign->remote;

        // A campaign only delivers when it, its ad set and its ad are all active.
        if ($live) {
            $this->client->post($r['ad_id'], ['status' => $status]);
            $this->client->post($r['adset_id'], ['status' => $status]);
        }
        $this->client->post($r['campaign_id'], ['status' => $status]);
    }

    public function remove(AdCampaign $campaign): void
    {
        $this->client->delete($campaign->remote['campaign_id']);
    }

    /** @return array{spend: float, impressions: int, clicks: int, review: ?string} */
    public function stats(AdCampaign $campaign): array
    {
        $row = $this->client->get($campaign->remote['campaign_id'].'/insights', [
            'fields' => 'spend,impressions,clicks',
            'date_preset' => 'maximum',
        ])['data'][0] ?? [];

        $review = null;
        if (! empty($campaign->remote['ad_id'])) {
            $ad = rescue(fn () => $this->client->get($campaign->remote['ad_id'], ['fields' => 'effective_status,ad_review_feedback']), [], false);
            $reasons = collect($ad['ad_review_feedback']['global'] ?? [])->keys()->implode(', ');
            $review = match ($ad['effective_status'] ?? null) {
                'DISAPPROVED' => 'Rejected by Facebook'.($reasons !== '' ? ': '.$reasons : ' - open the ad in Ads Manager to see why'),
                'PENDING_REVIEW', 'IN_PROCESS' => 'Under review by Facebook',
                'WITH_ISSUES' => 'Has issues - open it in Ads Manager',
                'ACTIVE' => 'Approved and delivering',
                'PAUSED', 'CAMPAIGN_PAUSED', 'ADSET_PAUSED' => 'Approved - paused',
                default => $ad['effective_status'] ?? null,
            };
        }

        return [
            'spend' => round((float) ($row['spend'] ?? 0), 2),
            'impressions' => (int) ($row['impressions'] ?? 0),
            'clicks' => (int) ($row['clicks'] ?? 0),
            'review' => $review,
        ];
    }

    public static function ready(MarketingConnection $meta): ?string
    {
        return match (true) {
            ! $meta->isConnected() => 'Connect Facebook in Marketing → Connections.',
            $meta->token_expires_at?->isPast() ?? false => 'The Facebook sign-in expired - reconnect it in Marketing → Connections.',
            ! $meta->setting('ad_account_id') => 'Pick a Facebook ad account in Marketing → Connections.',
            ! $meta->setting('page_id') => 'Pick the Facebook Page your ads run as in Marketing → Connections.',
            default => null,
        };
    }
}
