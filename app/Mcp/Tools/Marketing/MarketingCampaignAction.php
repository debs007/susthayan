<?php

namespace App\Mcp\Tools\Marketing;

use App\Mcp\Tools\AdminTool;
use App\Models\AdCampaign;
use App\Models\User;
use App\Services\Marketing\CampaignManager;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use RuntimeException;

#[Description('Acts on a Google / Facebook ad campaign from Marketing > Campaigns: publish (create it on the ad platform, paused), go_live (start spending), pause, sync (refresh spend, clicks and sales), or remove. go_live spends real money - confirm with the user and pass confirm: true.')]
class MarketingCampaignAction extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->required(),
            'action' => $schema->string()->enum(['publish', 'go_live', 'pause', 'sync', 'remove'])->required(),
            'confirm' => $schema->boolean()->description('Required true for go_live and remove.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $action = (string) $request->get('action');

        if (in_array($action, ['go_live', 'remove'], true) && $request->get('confirm') !== true) {
            throw new RuntimeException("Not done: confirm \"{$action}\" with the user, then call again with confirm: true.");
        }

        $campaign = AdCampaign::findOrFail($request->get('campaign_id'));
        $manager = app(CampaignManager::class);

        $ok = match ($action) {
            'publish' => $manager->publish($campaign),
            'go_live' => $manager->goLive($campaign),
            'pause' => $manager->pause($campaign),
            'sync' => $manager->sync($campaign),
            'remove' => $manager->remove($campaign),
        };

        $campaign->refresh();

        if (! $ok) {
            return Response::error("{$action} didn't go through: ".($campaign->last_error ?: 'the ad platform refused it - check Marketing > Connections.'));
        }

        return $this->json([
            'campaign_id' => $campaign->id,
            'name' => $campaign->name,
            'platform' => $campaign->platform,
            'status' => $campaign->status,
            'spend' => $campaign->spend,
            'clicks' => $campaign->clicks,
            'impressions' => $campaign->impressions,
        ]);
    }
}
