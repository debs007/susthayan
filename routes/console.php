<?php

use App\Services\Marketing\CampaignManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| Refresh ad spend / clicks / review status for live and paused campaigns.
| Runs hourly when the server's cron calls `php artisan schedule:run`
| every minute; without cron, the Campaigns pages refresh stale numbers
| themselves when opened.
*/
Artisan::command('marketing:sync-campaigns', function (CampaignManager $manager) {
    $manager->syncStale(hours: 1, limit: 200);
    $this->info('Campaign numbers refreshed.');
})->purpose('Refresh spend, clicks and review status of ad campaigns');

Schedule::command('marketing:sync-campaigns')->hourly()->withoutOverlapping();
