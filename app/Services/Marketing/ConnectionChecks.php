<?php

namespace App\Services\Marketing;

use App\Models\MarketingConnection;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * The "is everything working?" list on the Connections page: each check
 * either passes, fails with what to do about it, or is skipped because an
 * earlier step isn't done.
 *
 * @phpstan-type Check array{label: string, ok: ?bool, detail: string}
 */
class ConnectionChecks
{
    /** @return array<int, array{label: string, ok: ?bool, detail: string}> */
    public function run(MarketingConnection $connection): array
    {
        $checks = $connection->provider === MarketingConnection::GOOGLE
            ? $this->google($connection)
            : $this->meta($connection);

        $connection->mergeSettings(['checks' => $checks, 'checked_at' => now()->toIso8601String()])->save();

        return $checks;
    }

    private function google(MarketingConnection $c): array
    {
        $client = new GoogleClient($c);
        $checks = [];

        if (! $c->isConnected()) {
            return [['label' => 'Signed in to Google', 'ok' => false, 'detail' => 'Click "Connect Google" in step 2.']];
        }

        $checks[] = $this->attempt('Signed in to Google', function () use ($client, $c) {
            $client->accessToken();

            return 'As '.($c->account_name ?: 'your Google account').'.';
        });
        if ($checks[0]['ok'] === false) {
            return $checks;
        }

        $site = $c->setting('search_console_site');
        $checks[] = $site
            ? $this->attempt('Search Console', function () use ($client, $site) {
                $client->searchAnalytics($site, CarbonImmutable::today()->subDays(7), CarbonImmutable::today(), ['date'], 1);

                return "Reading search data for {$site}.";
            })
            : ['label' => 'Search Console', 'ok' => null, 'detail' => 'Pick your website in step 3.'];

        $property = $c->setting('analytics_property');
        $checks[] = $property
            ? $this->attempt('Google Analytics', function () use ($client, $property) {
                $client->analyticsReport($property, CarbonImmutable::today()->subDays(7), CarbonImmutable::today(), ['date'], ['sessions'], 1);

                return 'Reading visitor data from '.$property.'.';
            })
            : ['label' => 'Google Analytics', 'ok' => null, 'detail' => 'Pick your Analytics property in step 3 (optional).'];

        $customer = $c->setting('ads_customer_id');
        if (blank($c->credential('developer_token'))) {
            $checks[] = ['label' => 'Google Ads', 'ok' => null, 'detail' => 'Add a developer token in step 1 to run Google ads (optional).'];
        } elseif (! $customer) {
            $checks[] = ['label' => 'Google Ads', 'ok' => null, 'detail' => 'Pick your Google Ads account in step 3.'];
        } else {
            $checks[] = $this->attempt('Google Ads', function () use ($client, $customer, $c) {
                $row = $client->adsSearch($customer, 'SELECT customer.id, customer.currency_code, customer.status FROM customer LIMIT 1')[0]['customer'] ?? [];
                $currency = $row['currencyCode'] ?? '';
                $c->mergeSettings(['ads_currency' => $currency])->save();

                return 'Account '.GoogleClient::formatCustomerId($customer).' ('.($currency ?: '—').').'
                    .($currency && $currency !== 'INR' ? ' Budgets are entered in rupees but this account bills in '.$currency.'.' : '');
            });
        }

        $checks[] = $c->setting('pharmacy_certified')
            ? ['label' => 'Healthcare ad certification', 'ok' => true, 'detail' => 'Confirmed: LegitScript-certified and approved by Google for pharmacy ads.']
            : ['label' => 'Healthcare ad certification', 'ok' => null, 'detail' => 'Not confirmed yet. Pharmacy ads usually need LegitScript certification and Google\'s approval - without it, ads may be disapproved.'];

        return $checks;
    }

    private function meta(MarketingConnection $c): array
    {
        $client = new MetaClient($c);

        if (! $c->isConnected()) {
            return [['label' => 'Signed in to Facebook', 'ok' => false, 'detail' => 'Click "Connect Facebook" in step 2.']];
        }

        $checks = [];
        $checks[] = $this->attempt('Signed in to Facebook', function () use ($client, $c) {
            $client->get('me', ['fields' => 'id']);
            $expires = $c->token_expires_at;

            return 'As '.($c->account_name ?: 'your Facebook account').'.'
                .($expires ? ' Sign-in valid until '.$expires->format('d M Y').($c->tokenExpiringSoon() ? ' - reconnect soon.' : '.') : '');
        });
        if ($checks[0]['ok'] === false) {
            return $checks;
        }

        $checks[] = $this->attempt('Permissions', function () use ($client) {
            $missing = array_diff(['ads_management', 'pages_show_list'], $client->grantedPermissions());
            if ($missing) {
                throw new MarketingApiException('Not allowed: '.implode(', ', $missing).'. Click "Reconnect" and allow everything Facebook asks for.');
            }

            return 'Ads and Page access allowed.';
        });

        $account = $c->setting('ad_account_id');
        $checks[] = $account
            ? $this->attempt('Ad account', function () use ($client, $account, $c) {
                $a = $client->get($account, ['fields' => 'name,account_status,currency,disable_reason']);
                $c->mergeSettings(['ad_account_currency' => $a['currency'] ?? ''])->save();
                if ((int) ($a['account_status'] ?? 0) !== 1) {
                    throw new MarketingApiException(($a['name'] ?? $account).' is not active on Facebook (check billing and account status in Ads Manager).');
                }

                return ($a['name'] ?? $account).' is active ('.($a['currency'] ?? '—').').'
                    .(($a['currency'] ?? 'INR') !== 'INR' ? ' Budgets are entered in rupees but this account bills in '.$a['currency'].'.' : '');
            })
            : ['label' => 'Ad account', 'ok' => null, 'detail' => 'Pick your ad account in step 3.'];

        $checks[] = $c->setting('page_id')
            ? ['label' => 'Facebook Page', 'ok' => true, 'detail' => 'Ads will run as '.($c->setting('page_name') ?: 'your Page').'.']
            : ['label' => 'Facebook Page', 'ok' => null, 'detail' => 'Pick the Page your ads run as in step 3.'];

        $checks[] = $c->setting('pharmacy_certified')
            ? ['label' => 'Online pharmacy permission', 'ok' => true, 'detail' => 'Confirmed: LegitScript-certified and given written permission by Meta.']
            : ['label' => 'Online pharmacy permission', 'ok' => null, 'detail' => 'Not confirmed yet. Meta only allows online pharmacy ads with LegitScript certification and its written permission.'];

        return $checks;
    }

    private function attempt(string $label, callable $check): array
    {
        try {
            return ['label' => $label, 'ok' => true, 'detail' => (string) $check()];
        } catch (Throwable $e) {
            return ['label' => $label, 'ok' => false, 'detail' => $e instanceof MarketingApiException ? $e->getMessage() : 'Unexpected error: '.$e->getMessage()];
        }
    }
}
