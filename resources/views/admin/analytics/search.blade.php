{{-- "Search & web" tab (loaded on demand). $d from SeoInsights::for(). --}}
@php
    $num = fn ($v) => number_format((float) $v);
    $pathOf = fn (string $url) => (parse_url($url, PHP_URL_PATH) ?: '/').(parse_url($url, PHP_URL_QUERY) ? '?'.parse_url($url, PHP_URL_QUERY) : '');
@endphp

@if (! $d['connected'])
    <div class="rounded-xl border border-border bg-canvas-raised px-6 py-12 text-center">
        <p class="font-display text-lg font-semibold">See what people search to find you</p>
        <p class="mx-auto mt-1 max-w-lg text-sm text-ink-muted">Connect Google once and this tab shows your Google searches, clicks and website visitors - and which product pages people find but can't buy.</p>
        @if ($canManage)
            <a href="{{ route('admin.marketing.connections.index') }}" class="mt-4 inline-block rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Connect Google</a>
        @else
            <p class="mt-3 text-xs text-ink-muted">Ask a Super Admin to connect Google in Marketing → Connections.</p>
        @endif
    </div>
@else
    @php
        $s = $d['search'] ?? [];
        $t = $d['traffic'];
        $o = $d['opportunities'];
        $searchOk = ! isset($s['error']);
        $trafficOk = $t && ! isset($t['error']);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-ink-muted">
            <p>
                {{ $d['from']->format('d M') }} – {{ $d['to']->format('d M Y') }}
                @if ($d['site']) · Search Console: <span class="font-code text-ink">{{ $d['site'] }}</span> @endif
                @if ($d['property']) · Analytics: <span class="text-ink">{{ $d['property'] }}</span> @endif
                · Google's numbers run about 2 days behind and apply to all stores.
            </p>
            <button type="button" @click="load(true)" class="rounded-lg border border-border px-3 py-1.5 font-semibold text-primary-700">
                Refresh{{ $d['fetchedAt'] ? ' · fetched '.\Carbon\Carbon::parse($d['fetchedAt'])->diffForHumans() : '' }}
            </button>
        </div>

        {{-- Headline numbers --}}
        <div class="list-rise grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @if ($searchOk)
                @php
                    $prev = $s['totals']['previousClicks'];
                    $change = $prev > 0 ? round(($s['totals']['clicks'] - $prev) / $prev * 100, 1) : null;
                @endphp
                <x-portal.stat label="Clicks from Google search" :value="$num($s['totals']['clicks'])">
                    <x-portal.delta :value="$change" />
                </x-portal.stat>
                <x-portal.stat label="Times shown in Google" :value="$num($s['totals']['impressions'])" tone="mint" :hint="$s['totals']['ctr'].'% of them clicked'" />
                <x-portal.stat label="Average Google position" :value="$s['totals']['position'] ?: '—'" tone="lime" hint="1-10 is the first page of results" />
            @endif
            @if ($trafficOk)
                <x-portal.stat label="Website visits" :value="$num($t['totals']['sessions'])" tone="forest" :hint="$num($t['totals']['users']).' visitors · '.$num($t['totals']['newUsers']).' new'" />
            @endif
        </div>

        @if (! $searchOk)
            <p class="rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">{{ $s['error'] }}</p>
        @endif
        @if ($t && isset($t['error']))
            <p class="rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">Google Analytics: {{ $t['error'] }}</p>
        @endif

        {{-- Opportunities --}}
        @if ($searchOk)
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Found on Google, can't be bought</h3>
                    <p class="mb-3 text-xs text-ink-muted">Product pages people reach from Google that are out of stock everywhere or hidden. Restock these first.</p>
                    @forelse ($o['unavailable'] as $p)
                        <div class="flex items-start justify-between gap-3 border-t border-border py-2 first:border-0 first:pt-0">
                            <div class="min-w-0">
                                <a href="{{ $p['key'] }}" target="_blank" rel="noopener" class="block truncate text-sm font-medium text-ink hover:text-primary-700">{{ $p['name'] }}</a>
                                <span class="badge badge-plain badge-dot badge-red mt-1">{{ $p['reason'] }}</span>
                            </div>
                            <span class="whitespace-nowrap text-right font-code text-xs">{{ $num($p['impressions']) }} views<br><span class="text-ink-muted">{{ $num($p['clicks']) }} clicks</span></span>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-border px-3 py-6 text-center text-xs text-ink-muted">Every product page people find is in stock.</p>
                    @endforelse
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Almost on page one</h3>
                    <p class="mb-3 text-xs text-ink-muted">Searches where you're on Google's 2nd page (position 8-20). Better product names, descriptions or an article on the topic can lift them to page one.</p>
                    @forelse ($o['nearPageOne'] as $q)
                        <div class="flex items-start justify-between gap-3 border-t border-border py-2 first:border-0 first:pt-0">
                            <span class="min-w-0 truncate text-sm">{{ $q['key'] }}</span>
                            <span class="whitespace-nowrap text-right font-code text-xs">#{{ $q['position'] }}<br><span class="text-ink-muted">{{ $num($q['impressions']) }} views</span></span>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-border px-3 py-6 text-center text-xs text-ink-muted">Nothing close to page one with real demand right now.</p>
                    @endforelse
                </div>

                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Seen but rarely clicked</h3>
                    <p class="mb-3 text-xs text-ink-muted">You rank well but under 2% click. The page title or description Google shows isn't convincing - make it clearer (price, delivery, offer).</p>
                    @forelse ($o['lowClicks'] as $q)
                        <div class="flex items-start justify-between gap-3 border-t border-border py-2 first:border-0 first:pt-0">
                            <span class="min-w-0 truncate text-sm">{{ $q['key'] }}</span>
                            <span class="whitespace-nowrap text-right font-code text-xs">{{ $q['ctr'] }}%<br><span class="text-ink-muted">{{ $num($q['impressions']) }} views</span></span>
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-border px-3 py-6 text-center text-xs text-ink-muted">No well-ranked searches with a weak click rate.</p>
                    @endforelse
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">What people search to find you</h3>
                    <p class="mb-3 text-xs text-ink-muted">Top searches by clicks.</p>
                    <x-portal.bar-list label="Top Google searches by clicks" :rows="collect($s['queries'])->sortByDesc('clicks')->take(12)->values()->map(fn ($q) => [
                        'label' => $q['key'],
                        'sub' => '#'.$q['position'],
                        'value' => $q['clicks'],
                        'display' => $num($q['clicks']),
                        'tip' => [$num($q['impressions']).' views', $q['ctr'].'% clicked', 'Average position '.$q['position']],
                    ])" empty="No searches with clicks in this period yet." />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">Pages people land on from Google</h3>
                    <p class="mb-3 text-xs text-ink-muted">Top pages by clicks.</p>
                    <x-portal.bar-list label="Top pages from Google by clicks" :rows="collect($s['pages'])->sortByDesc('clicks')->take(12)->values()->map(fn ($p) => [
                        'label' => $p['label'] ?? $pathOf($p['key']),
                        'sub' => isset($p['label']) ? $pathOf($p['key']) : null,
                        'value' => $p['clicks'],
                        'display' => $num($p['clicks']),
                        'tip' => [$num($p['impressions']).' views', $p['ctr'].'% clicked'],
                    ])" empty="No pages with clicks in this period yet." />
                </div>
            </div>
        @endif

        @if ($trafficOk)
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">How visitors arrive</h3>
                    <p class="mb-3 text-xs text-ink-muted">Website visits by channel, from Google Analytics.</p>
                    <x-portal.bar-list label="Visits by channel" :ranked="false" :rows="collect($t['channels'])->map(fn ($r) => [
                        'label' => $r['sessionDefaultChannelGroup'],
                        'value' => $r['sessions'],
                        'display' => $num($r['sessions']),
                        'tip' => [$num($r['totalUsers']).' visitors'],
                    ])" empty="No visits recorded in this period." />
                </div>
                <div class="rounded-xl border border-border bg-canvas-raised p-5">
                    <h3 class="font-display text-base font-semibold">First page of each visit</h3>
                    <p class="mb-3 text-xs text-ink-muted">Where visits start.</p>
                    <x-portal.bar-list label="Visits by landing page" :rows="collect($t['landing'])->map(fn ($r) => [
                        'label' => $r['landingPage'] ?: '/',
                        'value' => $r['sessions'],
                        'display' => $num($r['sessions']),
                    ])" empty="No visits recorded in this period." />
                </div>
            </div>
        @elseif (! $t)
            <p class="rounded-lg border border-border bg-white/60 px-4 py-3 text-xs text-ink-muted">Pick a Google Analytics property in Marketing → Connections to add visitor numbers here.</p>
        @endif

        @if ($searchOk && count($s['queries']))
            <div class="rounded-xl border border-border bg-canvas-raised">
                <div class="px-5 py-4">
                    <h3 class="font-display text-base font-semibold">All searches</h3>
                    <p class="text-xs text-ink-muted">Top {{ min(count($s['queries']), 100) }} by times shown. Some searches are hidden by Google for privacy.</p>
                </div>
                <div class="max-h-[32rem] overflow-auto">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0">
                            <tr class="text-left text-xs uppercase tracking-wide">
                                <th class="px-5 py-2.5">Search</th>
                                <th class="px-3 py-2.5 text-right">Clicks</th>
                                <th class="px-3 py-2.5 text-right">Shown</th>
                                <th class="px-3 py-2.5 text-right">Clicked</th>
                                <th class="px-5 py-2.5 text-right">Position</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach (collect($s['queries'])->sortByDesc('impressions')->take(100) as $q)
                                <tr>
                                    <td class="px-5 py-2 text-xs">{{ $q['key'] }}</td>
                                    <td class="px-3 py-2 text-right font-code text-xs font-semibold">{{ $num($q['clicks']) }}</td>
                                    <td class="px-3 py-2 text-right font-code text-xs">{{ $num($q['impressions']) }}</td>
                                    <td class="px-3 py-2 text-right font-code text-xs">{{ $q['ctr'] }}%</td>
                                    <td class="px-5 py-2 text-right font-code text-xs">{{ $q['position'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endif
