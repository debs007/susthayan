@php
    $inr = fn ($v) => '₹'.number_format((float) $v);
    $live = $campaigns->whereIn('status', ['active', 'paused']);
    $spend = (float) $campaigns->sum('spend');
    $revenue = (float) $campaigns->sum('revenue');
    $orders = (int) $campaigns->sum('orders_count');
    $clicks = (int) $campaigns->sum('clicks');
@endphp

<x-layouts.app title="Ad campaigns">
    <x-portal.page-header
        title="Ad campaigns"
        highlight="campaigns"
        subtitle="Area-targeted ads on Facebook, Instagram and Google - with the orders each one actually brought in."
    >
        <x-slot:actions>
            <a href="{{ route('admin.marketing.connections.index') }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">Connections</a>
            @if ($live->isNotEmpty())
                <a href="{{ route('admin.marketing.campaigns.index', ['sync' => 1]) }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">Refresh numbers</a>
            @endif
            <a href="{{ route('admin.marketing.campaigns.create') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">New campaign</a>
        </x-slot:actions>
    </x-portal.page-header>

    @foreach (['success' => 'border-success-200 bg-success-50 text-success-600', 'error' => 'border-danger-200 bg-danger-50 text-danger-700'] as $key => $classes)
        @if (session($key))
            <div class="mb-6 rounded-lg border px-4 py-2.5 text-sm {{ $classes }}">{{ session($key) }}</div>
        @endif
    @endforeach

    @if ($ready['meta'] && $ready['google'])
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-canvas-raised px-5 py-4">
            <div>
                <p class="font-semibold">Connect an ad account to launch campaigns</p>
                <p class="text-xs text-ink-muted">You can already build drafts. Facebook: {{ $ready['meta'] }} Google: {{ $ready['google'] }}</p>
            </div>
            <a href="{{ route('admin.marketing.connections.index') }}" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Set up connections</a>
        </div>
    @endif

    @if ($campaigns->isEmpty())
        <div class="rounded-xl border border-dashed border-border bg-canvas-raised px-6 py-14 text-center">
            <p class="font-display text-lg font-semibold">No campaigns yet</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-ink-muted">Pick an over-the-counter category and the areas that order most - we'll suggest keywords and ad text from your own sales.</p>
            <a href="{{ route('admin.marketing.campaigns.create') }}" class="mt-4 inline-block rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Create your first campaign</a>
        </div>
    @else
        <div class="list-rise mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-portal.stat label="Ad spend" :value="$inr($spend)" hint="All campaigns, since launch" />
            <x-portal.stat label="Clicks" :value="number_format($clicks)" tone="mint" :hint="$spend > 0 && $clicks > 0 ? $inr($spend / $clicks).' per click' : 'Visits from ads'" />
            <x-portal.stat label="Orders from ads" :value="number_format($orders)" tone="lime" hint="Website orders through an ad link" />
            <x-portal.stat label="Sales from ads" :value="$inr($revenue)" tone="forest" :hint="$spend > 0 ? '₹'.number_format($revenue / $spend, 2).' back for every ₹1 spent' : 'Return shows once ads spend'" />
        </div>

        <div class="rounded-xl border border-border bg-canvas-raised">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wide">
                            <th class="px-5 py-2.5">Campaign</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5 text-right">Budget/day</th>
                            <th class="px-3 py-2.5 text-right">Spend</th>
                            <th class="px-3 py-2.5 text-right">Clicks</th>
                            <th class="px-3 py-2.5 text-right">Orders</th>
                            <th class="px-3 py-2.5 text-right">Sales</th>
                            <th class="px-5 py-2.5 text-right">Back per ₹1</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($campaigns as $c)
                            <tr class="cursor-pointer hover:bg-primary-50/40" onclick="window.location='{{ route('admin.marketing.campaigns.show', $c) }}'">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.marketing.campaigns.show', $c) }}" class="font-medium text-ink hover:text-primary-700">{{ $c->name }}</a>
                                    <span class="block text-[11px] text-ink-muted">{{ $c->platformLabel() }} · {{ $c->category?->name ?? '—' }} · {{ count($c->areas ?? []) }} {{ Str::plural('area', count($c->areas ?? [])) }}</span>
                                </td>
                                <td class="px-3 py-3">
                                    @include('admin.marketing.campaigns._status', ['campaign' => $c])
                                    @if ($c->last_error)
                                        <span class="mt-1 block max-w-[14rem] truncate text-[11px] text-danger-600" title="{{ $c->last_error }}">{{ $c->last_error }}</span>
                                    @elseif ($c->remote['review'] ?? null)
                                        <span class="mt-1 block max-w-[14rem] truncate text-[11px] text-ink-muted">{{ $c->remote['review'] }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right font-code text-xs">{{ $inr($c->daily_budget) }}</td>
                                <td class="px-3 py-3 text-right font-code text-xs">{{ $c->isPublished() ? $inr($c->spend) : '—' }}</td>
                                <td class="px-3 py-3 text-right font-code text-xs">{{ $c->isPublished() ? number_format($c->clicks) : '—' }}</td>
                                <td class="px-3 py-3 text-right font-code text-xs font-semibold">{{ number_format($c->orders_count) }}</td>
                                <td class="px-3 py-3 text-right font-code text-xs">{{ $inr($c->revenue ?? 0) }}</td>
                                <td class="px-5 py-3 text-right font-code text-xs">{{ (float) $c->spend > 0 ? '₹'.number_format(($c->revenue ?? 0) / (float) $c->spend, 2) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="border-t border-border px-5 py-3 text-[11px] text-ink-muted">Orders and sales count website orders placed after clicking the ad (the last ad clicked in the 30 days before ordering). App orders and walk-ins can't be traced to an ad. Spend and clicks come from Facebook/Google and refresh every few hours.</p>
        </div>
    @endif
</x-layouts.app>
