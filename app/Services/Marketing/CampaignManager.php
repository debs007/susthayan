<?php

namespace App\Services\Marketing;

use App\Models\AdCampaign;
use App\Models\MarketingConnection;
use Throwable;

/**
 * Lifecycle of an AdCampaign on its platform. Every action records what
 * happened on the campaign itself (status, last_error), so the admin sees
 * the outcome in plain words instead of an exception page.
 */
class CampaignManager
{
    private function publisher(AdCampaign $campaign): GoogleAdsPublisher|MetaAdsPublisher
    {
        return $campaign->platform === 'google' ? GoogleAdsPublisher::make() : MetaAdsPublisher::make();
    }

    /** Why this platform can't take campaigns yet, or null when it can. */
    public static function notReady(string $platform): ?string
    {
        return $platform === 'google'
            ? GoogleAdsPublisher::ready(MarketingConnection::for(MarketingConnection::GOOGLE))
            : MetaAdsPublisher::ready(MarketingConnection::for(MarketingConnection::META));
    }

    /** Create on the platform, paused, for a last look before going live. */
    public function publish(AdCampaign $campaign): bool
    {
        if ($campaign->isPublished()) {
            return true;
        }

        return $this->attempt($campaign, function () use ($campaign) {
            if ($why = self::notReady($campaign->platform)) {
                throw new MarketingApiException($why);
            }
            $result = $this->publisher($campaign)->publish($campaign);
            $campaign->forceFill([
                'remote' => $result['remote'],
                'geo_targets' => $result['geo'],
                'status' => 'paused',
                'launched_at' => now(),
            ]);
        });
    }

    public function goLive(AdCampaign $campaign): bool
    {
        return $this->attempt($campaign, function () use ($campaign) {
            $this->publisher($campaign)->setStatus($campaign, true);
            $campaign->status = 'active';
        });
    }

    public function pause(AdCampaign $campaign): bool
    {
        return $this->attempt($campaign, function () use ($campaign) {
            $this->publisher($campaign)->setStatus($campaign, false);
            $campaign->status = 'paused';
        });
    }

    public function remove(AdCampaign $campaign): bool
    {
        if (! $campaign->isPublished()) {
            $campaign->delete();

            return true;
        }

        return $this->attempt($campaign, function () use ($campaign) {
            $this->publisher($campaign)->remove($campaign);
            $campaign->status = 'removed';
        });
    }

    /** Pull spend / impressions / clicks and the ad review status. */
    public function sync(AdCampaign $campaign): bool
    {
        if (! $campaign->isPublished() || $campaign->status === 'removed') {
            return false;
        }

        try {
            $stats = $this->publisher($campaign)->stats($campaign);
            $remote = $campaign->remote;
            $remote['review'] = $stats['review'];
            $campaign->forceFill([
                'spend' => $stats['spend'],
                'impressions' => $stats['impressions'],
                'clicks' => $stats['clicks'],
                'remote' => $remote,
                'stats_synced_at' => now(),
            ])->save();

            return true;
        } catch (Throwable $e) {
            // A failed refresh isn't a failed campaign - keep the status, note the problem.
            $campaign->forceFill([
                'last_error' => 'Couldn\'t refresh the numbers: '.$this->message($e),
                'stats_synced_at' => now(),
            ])->save();

            return false;
        }
    }

    /** Refresh campaigns whose numbers are older than $hours (a few per call, so pages stay quick). */
    public function syncStale(int $hours = 3, int $limit = 5): void
    {
        AdCampaign::query()
            ->whereIn('status', ['active', 'paused'])
            ->whereNotNull('launched_at')
            ->where(fn ($q) => $q->whereNull('stats_synced_at')->orWhere('stats_synced_at', '<', now()->subHours($hours)))
            ->orderBy('stats_synced_at')
            ->limit($limit)
            ->get()
            ->each(fn (AdCampaign $c) => $this->sync($c));
    }

    private function attempt(AdCampaign $campaign, callable $action): bool
    {
        try {
            $action();
            $campaign->last_error = null;
            $campaign->save();

            return true;
        } catch (Throwable $e) {
            $campaign->forceFill([
                'last_error' => $this->message($e),
                'status' => $campaign->isPublished() ? $campaign->getOriginal('status') : 'failed',
            ])->save();

            return false;
        }
    }

    private function message(Throwable $e): string
    {
        return $e instanceof MarketingApiException ? $e->getMessage() : 'Unexpected error: '.$e->getMessage();
    }
}
