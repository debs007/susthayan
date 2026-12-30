<?php

namespace App\Providers;

use App\Services\Payment\LogPaymentGateway;
use App\Services\Payment\PaymentGatewayInterface;
use App\Services\Payment\RazorpayGateway;
use App\Services\Payout\LogPayoutGateway;
use App\Services\Payout\PayoutGatewayInterface;
use App\Services\Payout\RazorpayXPayoutGateway;
use App\Services\Sms\LogSmsProvider;
use App\Services\Sms\Msg91SmsProvider;
use App\Services\Sms\SmsProviderInterface;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use App\View\Composers\PortalLayoutComposer;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Claude connector: OAuth sign-in is the browser authorization-code
        // flow only. No device-code sign-in (it would skip the Super Admin
        // check on the approval page).
        if (class_exists(\Laravel\Passport\Passport::class)) {
            \Laravel\Passport\Passport::$deviceCodeGrantEnabled = false;
        }

        $this->app->bind(SmsProviderInterface::class, function () {
            return match (config('services.sms.provider', 'log')) {
                'msg91' => new Msg91SmsProvider(
                    config('services.msg91.authkey'),
                    config('services.msg91.sender_id'),
                ),
                default => new LogSmsProvider(),
            };
        });

        $this->app->bind(PaymentGatewayInterface::class, function () {
            return match (config('services.payment.gateway', 'log')) {
                'razorpay' => new RazorpayGateway(
                    config('services.razorpay.key'),
                    config('services.razorpay.secret'),
                    config('services.razorpay.webhook_secret'),
                ),
                default => new LogPaymentGateway(),
            };
        });

        $this->app->bind(PayoutGatewayInterface::class, function () {
            return match (config('services.payout.gateway', 'log')) {
                'razorpayx' => new RazorpayXPayoutGateway(
                    config('services.razorpay.key'),
                    config('services.razorpay.secret'),
                    config('services.razorpay.x_account_number'),
                ),
                default => new LogPayoutGateway(),
            };
        });
    }

    public function boot(): void
    {
        // Shared by /auth/customer/otp/request and /auth/staff/login (both can
        // trigger an OTP send) - keyed by whichever identifier the request
        // actually carries, falling back to IP so it still applies either way.
        RateLimiter::for('otp', function (Request $request) {
            $key = $request->input('mobile') ?? $request->input('login') ?? $request->ip();

            return Limit::perMinute(3)->by($key);
        });

        // Singleton so the counts run once per request even though the
        // layout renders once per page.
        $this->app->singleton(PortalLayoutComposer::class);
        View::composer(['components.layouts.app', 'franchise.orders.index', 'franchise.dashboard'], PortalLayoutComposer::class);

        $this->bootClaudeConnector();
    }

    /**
     * Claude connector (MCP over OAuth). Only does anything once
     * laravel/passport is installed - see Admin > Claude connector.
     */
    private function bootClaudeConnector(): void
    {
        RateLimiter::for('mcp', fn (Request $request) => Limit::perMinute(max(10, (int) config('mcp.rate_limit', 120)))
            ->by('mcp:'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // Discovery and client registration are public - keep them cheap.
        RateLimiter::for('mcp-oauth', fn (Request $request) => Limit::perMinute(30)->by('mcp-oauth:'.$request->ip()));

        if (! class_exists(\Laravel\Passport\Passport::class)) {
            return;
        }

        \Laravel\Passport\Passport::authorizationView(fn (array $parameters) => view('mcp.authorize', $parameters));
        \Laravel\Passport\Passport::tokensExpireIn(\Carbon\CarbonInterval::hours(max(1, (int) config('mcp.access_token_hours', 8))));
        \Laravel\Passport\Passport::refreshTokensExpireIn(\Carbon\CarbonInterval::days(max(1, (int) config('mcp.refresh_token_days', 30))));
    }
}
