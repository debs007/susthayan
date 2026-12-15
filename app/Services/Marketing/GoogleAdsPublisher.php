<?php

namespace App\Services\Marketing;

use App\Models\AdCampaign;
use App\Models\MarketingConnection;

/**
 * Turns an AdCampaign into a Google Search campaign in one atomic request:
 * budget → campaign (paused) → locations → ad group → keywords → ad.
 */
class GoogleAdsPublisher
{
    public function __construct(private readonly GoogleClient $client) {}

    public static function make(): self
    {
        return new self(GoogleClient::make());
    }

    private function customerId(): string
    {
        $id = $this->client->connection()->setting('ads_customer_id');
        if (! $id) {
            throw new MarketingApiException('Pick a Google Ads account in Marketing → Connections (step 3) first.');
        }

        return GoogleClient::cleanCustomerId($id);
    }

    /**
     * Pincodes first, falling back to the pincode's city when Google
     * doesn't know the pincode.
     *
     * @return array<int, array{input: string, matched: ?string, resource: ?string}>
     */
    public function resolveAreas(AdCampaign $campaign): array
    {
        $areas = collect($campaign->areas ?? []);
        $found = $this->client->suggestLocations($areas->pluck('value')->unique()->values()->all());

        $missingCities = $areas->filter(fn ($a) => ! isset($found[$a['value']]) && ! empty($a['city']))->pluck('city')->unique()->values()->all();
        $cities = $missingCities ? $this->client->suggestLocations($missingCities) : [];

        return $areas->map(function ($a) use ($found, $cities) {
            $hit = $found[$a['value']] ?? (! empty($a['city']) ? ($cities[$a['city']] ?? null) : null);

            return [
                'input' => $a['value'].(! empty($a['city']) && $a['type'] === 'pincode' ? ' ('.$a['city'].')' : ''),
                'matched' => $hit ? $hit['name'].' · '.$hit['type'] : null,
                'resource' => $hit['resource'] ?? null,
            ];
        })->values()->all();
    }

    /** @return array{0: array, 1: array} [operations, geo targets] */
    public function buildOperations(AdCampaign $campaign, ?array $geo = null): array
    {
        $customer = $this->customerId();
        $geo ??= $this->resolveAreas($campaign);
        $locations = collect($geo)->pluck('resource')->filter()->unique()->values();

        if ($locations->isEmpty()) {
            throw new MarketingApiException('Google couldn\'t match any of the areas to a place it can target. Try adding the city names.');
        }

        $budget = "customers/{$customer}/campaignBudgets/-1";
        $camp = "customers/{$customer}/campaigns/-2";
        $group = "customers/{$customer}/adGroups/-3";
        $label = mb_substr($campaign->name, 0, 200);

        $campaignFields = [
            'resourceName' => $camp,
            'name' => $label.' · '.$campaign->utm_campaign,
            'status' => 'PAUSED',
            'advertisingChannelType' => 'SEARCH',
            'campaignBudget' => $budget,
            // Maximize clicks within the daily budget.
            'targetSpend' => (object) [],
            'networkSettings' => [
                'targetGoogleSearch' => true,
                'targetSearchNetwork' => false,
                'targetContentNetwork' => false,
                'targetPartnerSearchNetwork' => false,
            ],
            // People actually in the area - not people merely searching about it.
            'geoTargetTypeSetting' => ['positiveGeoTargetType' => 'PRESENCE'],
            'containsEuPoliticalAdvertising' => 'DOES_NOT_CONTAIN_EU_POLITICAL_ADVERTISING',
        ];
        // Starting today = Google's default (now); a past time is rejected.
        if ($campaign->starts_on->isFuture()) {
            $campaignFields['startDateTime'] = $campaign->starts_on->format('Y-m-d').' 00:00:00';
        }
        if ($campaign->ends_on) {
            $campaignFields['endDateTime'] = $campaign->ends_on->format('Y-m-d').' 23:59:59';
        }

        $operations = [
            ['campaignBudgetOperation' => ['create' => [
                'resourceName' => $budget,
                'name' => $label.' budget · '.$campaign->utm_campaign,
                'amountMicros' => (string) (int) round((float) $campaign->daily_budget * 1_000_000),
                'deliveryMethod' => 'STANDARD',
                'explicitlyShared' => false,
            ]]],
            ['campaignOperation' => ['create' => $campaignFields]],
        ];

        foreach ($locations as $resource) {
            $operations[] = ['campaignCriterionOperation' => ['create' => [
                'campaign' => $camp,
                'location' => ['geoTargetConstant' => $resource],
            ]]];
        }

        $operations[] = ['adGroupOperation' => ['create' => [
            'resourceName' => $group,
            'name' => mb_substr($label, 0, 240),
            'campaign' => $camp,
            'status' => 'ENABLED',
            'type' => 'SEARCH_STANDARD',
        ]]];

        foreach ($campaign->keywords ?? [] as $keyword) {
            $operations[] = ['adGroupCriterionOperation' => ['create' => [
                'adGroup' => $group,
                'status' => 'ENABLED',
                'keyword' => ['text' => $keyword, 'matchType' => 'PHRASE'],
            ]]];
        }

        $operations[] = ['adGroupAdOperation' => ['create' => [
            'adGroup' => $group,
            'status' => 'ENABLED',
            'ad' => [
                'finalUrls' => [$campaign->trackedUrl()],
                'responsiveSearchAd' => [
                    'headlines' => array_map(fn ($t) => ['text' => $t], array_values($campaign->headlines ?? [])),
                    'descriptions' => array_map(fn ($t) => ['text' => $t], array_values($campaign->descriptions ?? [])),
                ],
            ],
        ]]];

        return [$operations, $geo];
    }

    /** Creates everything paused. @return array{remote: array, geo: array} */
    public function publish(AdCampaign $campaign): array
    {
        $customer = $this->customerId();
        [$operations, $geo] = $this->buildOperations($campaign);
        $response = $this->client->adsMutate($customer, $operations);

        $remote = ['customer_id' => $customer];
        foreach ($response['mutateOperationResponses'] ?? [] as $result) {
            foreach (['campaignBudgetResult' => 'budget', 'campaignResult' => 'campaign', 'adGroupResult' => 'ad_group', 'adGroupAdResult' => 'ad'] as $key => $name) {
                if (isset($result[$key]['resourceName'])) {
                    $remote[$name] = $result[$key]['resourceName'];
                }
            }
        }

        if (empty($remote['campaign'])) {
            throw new MarketingApiException('Google accepted the request but returned no campaign. Check Google Ads before trying again.');
        }
        $remote['campaign_id'] = basename($remote['campaign']);

        return ['remote' => $remote, 'geo' => $geo];
    }

    public function setStatus(AdCampaign $campaign, bool $live): void
    {
        $this->client->campaignsMutate($campaign->remote['customer_id'], [[
            'update' => ['resourceName' => $campaign->remote['campaign'], 'status' => $live ? 'ENABLED' : 'PAUSED'],
            'updateMask' => 'status',
        ]]);
    }

    public function remove(AdCampaign $campaign): void
    {
        $this->client->campaignsMutate($campaign->remote['customer_id'], [['remove' => $campaign->remote['campaign']]]);
    }

    /** @return array{spend: float, impressions: int, clicks: int, review: ?string} */
    public function stats(AdCampaign $campaign): array
    {
        $customer = $campaign->remote['customer_id'];
        $id = (int) $campaign->remote['campaign_id'];
        $from = $campaign->starts_on->format('Y-m-d');
        $to = now()->format('Y-m-d');

        $spend = 0.0;
        $impressions = 0;
        $clicks = 0;
        if ($from <= $to) {
            foreach ($this->client->adsSearch($customer, "SELECT metrics.cost_micros, metrics.impressions, metrics.clicks FROM campaign WHERE campaign.id = {$id} AND segments.date BETWEEN '{$from}' AND '{$to}'") as $row) {
                $spend += (int) ($row['metrics']['costMicros'] ?? 0) / 1_000_000;
                $impressions += (int) ($row['metrics']['impressions'] ?? 0);
                $clicks += (int) ($row['metrics']['clicks'] ?? 0);
            }
        }

        $review = null;
        $ads = $this->client->adsSearch($customer, "SELECT ad_group_ad.policy_summary.approval_status, ad_group_ad.policy_summary.review_status FROM ad_group_ad WHERE campaign.id = {$id}");
        if ($policy = $ads[0]['adGroupAd']['policySummary'] ?? null) {
            $review = match ($policy['approvalStatus'] ?? '') {
                'APPROVED' => 'Approved by Google',
                'APPROVED_LIMITED' => 'Approved (limited) by Google',
                'DISAPPROVED' => 'Disapproved by Google - open the ad in Google Ads to see why',
                'AREA_OF_INTEREST_ONLY' => 'Limited to areas of interest',
                default => ($policy['reviewStatus'] ?? '') === 'REVIEWED' ? 'Reviewed' : 'Under review by Google',
            };
        }

        return ['spend' => round($spend, 2), 'impressions' => $impressions, 'clicks' => $clicks, 'review' => $review];
    }

    public static function ready(MarketingConnection $google): ?string
    {
        return match (true) {
            ! $google->isConnected() => 'Connect Google in Marketing → Connections.',
            blank($google->credential('developer_token')) => 'Add your Google Ads developer token in Marketing → Connections.',
            ! $google->setting('ads_customer_id') => 'Pick a Google Ads account in Marketing → Connections.',
            default => null,
        };
    }
}
