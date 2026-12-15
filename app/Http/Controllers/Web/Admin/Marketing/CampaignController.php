<?php

namespace App\Http\Controllers\Web\Admin\Marketing;

use App\Http\Controllers\Controller;
use App\Models\AdCampaign;
use App\Models\Category;
use App\Models\MarketingConnection;
use App\Services\Marketing\CampaignManager;
use App\Services\Marketing\CampaignSuggestions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

/**
 * Marketing → Campaigns: build an area-targeted ad for an over-the-counter
 * category, create it paused on Facebook and/or Google, review, go live,
 * and see what it brought in (orders that arrived through its link).
 */
class CampaignController extends Controller
{
    private ?string $uploadedImage = null;

    public function __construct(private readonly CampaignManager $manager) {}

    public function index(Request $request): View
    {
        if ($request->boolean('sync')) {
            AdCampaign::whereIn('status', ['active', 'paused'])->whereNotNull('launched_at')->get()->each(fn ($c) => $this->manager->sync($c));
        } else {
            $this->manager->syncStale();
        }

        $campaigns = AdCampaign::query()
            ->with('category')
            ->withCount(['soldOrders as orders_count'])
            ->withSum('soldOrders as revenue', 'total_amount')
            ->latest()
            ->get();

        return view('admin.marketing.campaigns.index', [
            'campaigns' => $campaigns,
            'ready' => [
                'meta' => CampaignManager::notReady('meta'),
                'google' => CampaignManager::notReady('google'),
            ],
        ]);
    }

    public function create(CampaignSuggestions $suggestions): View
    {
        return $this->form(new AdCampaign([
            'starts_on' => today(),
            'daily_budget' => 500,
        ]), $suggestions);
    }

    public function edit(AdCampaign $campaign, CampaignSuggestions $suggestions): View
    {
        abort_if($campaign->isPublished(), 403, 'This campaign is already on '.$campaign->platformLabel().' - change it there, or remove it and create a new one.');

        return $this->form($campaign, $suggestions);
    }

    private function form(AdCampaign $campaign, CampaignSuggestions $suggestions): View
    {
        return view('admin.marketing.campaigns.form', [
            'campaign' => $campaign,
            'categories' => $suggestions->categories(),
            'areas' => $suggestions->areas(),
            'ready' => [
                'meta' => CampaignManager::notReady('meta'),
                'google' => CampaignManager::notReady('google'),
            ],
            'pageName' => MarketingConnection::for(MarketingConnection::META)->setting('page_name') ?: config('app.name'),
            'certified' => [
                'meta' => (bool) MarketingConnection::for(MarketingConnection::META)->setting('pharmacy_certified'),
                'google' => (bool) MarketingConnection::for(MarketingConnection::GOOGLE)->setting('pharmacy_certified'),
            ],
        ]);
    }

    public function store(Request $request, CampaignSuggestions $suggestions): RedirectResponse
    {
        $data = $this->validated($request, $suggestions, null);
        $launch = $request->input('action') === 'launch';
        $created = [];

        foreach ($data['platforms'] as $platform) {
            $campaign = AdCampaign::create($this->attributes($data, $platform, $request) + [
                'utm_campaign' => $this->newKey(),
                'created_by' => $request->user()->id,
                'status' => 'draft',
            ]);
            if ($launch) {
                $this->manager->publish($campaign);
            }
            $created[] = $campaign->refresh();
        }

        return $this->afterSave($created, $launch);
    }

    public function update(Request $request, AdCampaign $campaign, CampaignSuggestions $suggestions): RedirectResponse
    {
        abort_if($campaign->isPublished(), 403);

        $data = $this->validated($request, $suggestions, $campaign);
        $launch = $request->input('action') === 'launch';
        $campaign->fill($this->attributes($data, $campaign->platform, $request, $campaign))->forceFill(['status' => 'draft', 'last_error' => null])->save();

        if ($launch) {
            $this->manager->publish($campaign);
        }

        return $this->afterSave([$campaign->refresh()], $launch);
    }

    public function show(AdCampaign $campaign): View
    {
        if ($campaign->isPublished() && (! $campaign->stats_synced_at || $campaign->stats_synced_at->lt(now()->subHours(1)))) {
            $this->manager->sync($campaign);
            $campaign->refresh();
        }

        $orders = $campaign->soldOrders()->with('user')->latest()->limit(20)->get();

        return view('admin.marketing.campaigns.show', [
            'campaign' => $campaign,
            'orders' => $orders,
            'totals' => $campaign->soldOrders()->selectRaw('COUNT(*) as orders, COALESCE(SUM(total_amount), 0) as revenue')->first(),
            'certified' => (bool) MarketingConnection::for($campaign->platform === 'meta' ? MarketingConnection::META : MarketingConnection::GOOGLE)->setting('pharmacy_certified'),
        ]);
    }

    public function publish(AdCampaign $campaign): RedirectResponse
    {
        $ok = $this->manager->publish($campaign);

        return redirect()->route('admin.marketing.campaigns.show', $campaign)->with(
            $ok ? 'success' : 'error',
            $ok ? 'Created on '.$campaign->platformLabel().' - paused. Check it, then click "Go live".' : 'Couldn\'t create it on '.$campaign->platformLabel().' - see the message below.'
        );
    }

    public function goLive(AdCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isPublished(), 404);
        $ok = $this->manager->goLive($campaign);

        return back()->with($ok ? 'success' : 'error', $ok
            ? 'Live. '.$campaign->platformLabel().' still reviews new ads (usually within a day) before they show.'
            : 'Couldn\'t switch it on - see the message below.');
    }

    public function pause(AdCampaign $campaign): RedirectResponse
    {
        abort_unless($campaign->isPublished(), 404);
        $ok = $this->manager->pause($campaign);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Paused - it stops spending within a few minutes.' : 'Couldn\'t pause it - see the message below.');
    }

    public function sync(AdCampaign $campaign): RedirectResponse
    {
        $this->manager->sync($campaign);

        return back()->with('success', 'Numbers refreshed.');
    }

    public function destroy(AdCampaign $campaign): RedirectResponse
    {
        $published = $campaign->isPublished();
        $ok = $this->manager->remove($campaign);

        if (! $published) {
            return redirect()->route('admin.marketing.campaigns.index')->with('success', 'Draft deleted.');
        }

        return back()->with($ok ? 'success' : 'error', $ok
            ? 'Removed from '.$campaign->platformLabel().'. Its sales history stays here.'
            : 'Couldn\'t remove it - see the message below.');
    }

    // ------------------------------------------------------------------

    private function afterSave(array $campaigns, bool $launch): RedirectResponse
    {
        $failed = collect($campaigns)->where('status', 'failed');

        if (count($campaigns) === 1) {
            $c = $campaigns[0];

            return redirect()->route('admin.marketing.campaigns.show', $c)->with(
                $failed->isEmpty() ? 'success' : 'error',
                ! $launch ? 'Draft saved.' : ($failed->isEmpty() ? 'Created on '.$c->platformLabel().' - paused. Check it, then click "Go live".' : 'Saved, but '.$c->platformLabel().' didn\'t accept it - see the message below.')
            );
        }

        return redirect()->route('admin.marketing.campaigns.index')->with(
            $failed->isEmpty() ? 'success' : 'error',
            ! $launch ? 'Drafts saved.' : ($failed->isEmpty() ? 'Created on both platforms - paused. Open each to go live.' : 'Saved. '.$failed->map->platformLabel()->implode(' and ').' didn\'t accept it - open it to see why.')
        );
    }

    private function newKey(): string
    {
        do {
            $key = 'sh-'.now()->format('ymd').'-'.Str::lower(Str::random(5));
        } while (AdCampaign::where('utm_campaign', $key)->exists());

        return $key;
    }

    private function attributes(array $data, string $platform, Request $request, ?AdCampaign $existing = null): array
    {
        $attributes = [
            'platform' => $platform,
            'name' => $data['name'],
            'category_id' => $data['category_id'],
            'landing_url' => $data['landing_url'],
            'areas' => $data['areas'],
            'daily_budget' => $data['daily_budget'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'] ?? null,
        ];

        if ($platform === 'meta') {
            $attributes += [
                'headline' => $data['headline'],
                'primary_text' => $data['primary_text'],
                'description' => $data['description'] ?? null,
                // Stored once even when one form creates campaigns on both platforms.
                'image_path' => $request->hasFile('image')
                    ? ($this->uploadedImage ??= $request->file('image')->store('ad-creatives', 'public'))
                    : $existing?->image_path,
            ];
        } else {
            $attributes += [
                'headlines' => $data['headlines'],
                'descriptions' => $data['descriptions'],
                'keywords' => $data['keywords'],
            ];
        }

        return $attributes;
    }

    private function validated(Request $request, CampaignSuggestions $suggestions, ?AdCampaign $existing): array
    {
        $lines = fn (?string $text) => collect(preg_split('/\r\n|\r|\n/', (string) $text))->map(fn ($l) => trim($l))->filter()->unique()->values()->all();
        $request->merge([
            'headlines' => $lines($request->input('headlines_text')),
            'descriptions' => $lines($request->input('descriptions_text')),
            'keywords' => collect($lines($request->input('keywords_text')))->map(fn ($k) => mb_strtolower($k))->unique()->values()->all(),
        ]);

        $platforms = $existing ? [$existing->platform] : (array) $request->input('platforms', []);
        $meta = in_array('meta', $platforms, true);
        $google = in_array('google', $platforms, true);
        $hasImage = filled($existing?->image_path);

        $validator = validator($request->all() + ['image' => $request->file('image')], [
            'platforms' => [$existing ? 'nullable' : 'required', 'array', 'min:1'],
            'platforms.*' => ['in:meta,google'],
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'areas_text' => ['required', 'string', 'max:3000'],
            'daily_budget' => ['required', 'numeric', 'min:100', 'max:1000000'],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'landing_url' => ['required', 'url', 'max:900'],
            // Facebook
            'headline' => [$meta ? 'required' : 'nullable', 'string', 'max:40'],
            'primary_text' => [$meta ? 'required' : 'nullable', 'string', 'max:600'],
            'description' => ['nullable', 'string', 'max:60'],
            'image' => [$meta && ! $hasImage ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png', 'max:8192', 'dimensions:min_width=600,min_height=600'],
            // Google
            'headlines' => [$google ? 'required' : 'nullable', 'array', $google ? 'min:3' : 'min:0', 'max:15'],
            'headlines.*' => $google ? ['string', 'max:30'] : ['nullable'],
            'descriptions' => [$google ? 'required' : 'nullable', 'array', $google ? 'min:2' : 'min:0', 'max:4'],
            'descriptions.*' => $google ? ['string', 'max:90'] : ['nullable'],
            'keywords' => [$google ? 'required' : 'nullable', 'array', $google ? 'min:1' : 'min:0', 'max:30'],
            'keywords.*' => $google ? ['string', 'max:80'] : ['nullable'],
        ], [
            'platforms.required' => 'Pick Facebook & Instagram, Google, or both.',
            'daily_budget.min' => 'The daily budget needs to be at least ₹100.',
            'starts_on.after_or_equal' => 'The start date can\'t be in the past.',
            'image.required' => 'Facebook ads need an image (square, at least 600×600, ideally 1080×1080).',
            'image.dimensions' => 'The image should be at least 600×600 pixels.',
            'headlines.min' => 'Google needs at least 3 headlines (one per line).',
            'headlines.*.max' => 'Each Google headline can be at most 30 characters.',
            'descriptions.min' => 'Google needs at least 2 descriptions (one per line).',
            'descriptions.*.max' => 'Each Google description can be at most 90 characters.',
            'keywords.min' => 'Add at least one keyword for Google (one per line).',
        ]);

        $validator->after(function (Validator $v) use ($request, $suggestions, $meta, $google) {
            // The link must come back to our website, or sales can't be counted.
            $host = parse_url((string) $request->input('landing_url'), PHP_URL_HOST);
            $ours = array_filter([parse_url(config('app.url'), PHP_URL_HOST), $request->getHost()]);
            if ($host && ! in_array($host, $ours, true)) {
                $v->errors()->add('landing_url', 'The link must be a page on your own website ('.implode(' or ', array_unique($ours)).'), so orders from the ad can be counted.');
            }

            // Only categories with over-the-counter products can be advertised.
            if ($request->filled('category_id') && ! DB::table('products')->where('category_id', $request->input('category_id'))->where('is_active', true)->where('prescription_required', false)->exists()) {
                $v->errors()->add('category_id', 'This category only has prescription medicines, which can\'t be advertised.');
            }

            // No prescription medicine names anywhere in the ad (only the
            // platforms being used - hidden sections don't count).
            $text = mb_strtolower(implode(' | ', array_merge(
                [$request->input('name')],
                $meta ? [$request->input('headline'), $request->input('primary_text'), $request->input('description')] : [],
                $google ? array_merge((array) $request->input('headlines'), (array) $request->input('descriptions'), (array) $request->input('keywords')) : [],
            )));
            $hits = $suggestions->prescriptionNames()->filter(fn ($n) => str_contains($text, $n))->take(3);
            if ($hits->isNotEmpty()) {
                $v->errors()->add('headline', 'Remove prescription medicine names from the ad and keywords: '.$hits->implode(', ').'. Prescription medicines can\'t be advertised.');
            }

            if (count($this->parseAreas((string) $request->input('areas_text'), $suggestions)) === 0) {
                $v->errors()->add('areas_text', 'Add at least one 6-digit pincode or city.');
            }
        });

        $validator->after(function (Validator $v) use ($request, $platforms) {
            // Launching needs the platform connected; a draft can wait.
            if ($request->input('action') === 'launch') {
                foreach ($platforms as $platform) {
                    if (in_array($platform, ['meta', 'google'], true) && ($why = CampaignManager::notReady($platform))) {
                        $v->errors()->add('platforms', $why.' (You can still save it as a draft.)');
                    }
                }
            }
        });

        $data = $validator->validate();
        $data['platforms'] = $platforms;

        $data['areas'] = $this->parseAreas((string) $request->input('areas_text'), $suggestions);
        $data['headlines'] = $request->input('headlines');
        $data['descriptions'] = $request->input('descriptions');
        $data['keywords'] = $request->input('keywords');

        return $data;
    }

    /**
     * "700091, 700064\nKolkata" -> [{type: pincode, value: 700091, city: Kolkata}, {type: city, value: Kolkata}]
     *
     * @return array<int, array{type: string, value: string, city?: ?string}>
     */
    private function parseAreas(string $text, CampaignSuggestions $suggestions): array
    {
        return collect(preg_split('/[\n,;]+/', $text))
            ->map(fn ($v) => trim(preg_replace('/\s+/', ' ', $v)))
            ->filter(fn ($v) => $v !== '' && mb_strlen($v) <= 60)
            ->unique(fn ($v) => mb_strtolower($v))
            ->take(50)
            ->map(fn ($v) => preg_match('/^\d{6}$/', $v)
                ? ['type' => 'pincode', 'value' => $v, 'city' => $suggestions->cityFor($v)]
                : ['type' => 'city', 'value' => Str::title($v)])
            ->values()->all();
    }
}
