@php
    $inr = fn ($v, $d = 0) => '₹'.number_format((float) $v, $d);
    $c = $campaign;
    $revenue = (float) $totals->revenue;
    $ordersCount = (int) $totals->orders;
    $return = (float) $c->spend > 0 ? $revenue / (float) $c->spend : null;
@endphp

<x-layouts.app :title="$c->name">
    <x-portal.page-header :title="$c->name" :subtitle="$c->platformLabel().' · '.($c->category?->name ?? 'No category').' · created '.$c->created_at->format('d M Y').($c->creator ? ' by '.$c->creator->name : '')">
        <x-slot:actions>
            <a href="{{ route('admin.marketing.campaigns.index') }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">All campaigns</a>
        </x-slot:actions>
    </x-portal.page-header>

    @foreach (['success' => 'border-success-200 bg-success-50 text-success-600', 'error' => 'border-danger-200 bg-danger-50 text-danger-700'] as $key => $classes)
        @if (session($key))
            <div class="mb-4 rounded-lg border px-4 py-2.5 text-sm {{ $classes }}">{{ session($key) }}</div>
        @endif
    @endforeach
    @if ($c->last_error)
        <div class="mb-4 rounded-lg border border-danger-200 bg-danger-50 px-4 py-3 text-sm text-danger-700">
            <p class="font-semibold">{{ $c->platformLabel() }} said:</p>
            <p class="mt-0.5">{{ $c->last_error }}</p>
        </div>
    @endif

    {{-- Status & actions --}}
    <section class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border bg-canvas-raised px-5 py-4">
        <div class="flex flex-wrap items-center gap-3">
            @include('admin.marketing.campaigns._status', ['campaign' => $c])
            <span class="text-sm text-ink-muted">
                @switch($c->status)
                    @case('draft') Not on {{ $c->platformLabel() }} yet. @break
                    @case('failed') {{ $c->platformLabel() }} didn't accept it - fix the issue above, then try again. @break
                    @case('paused') On {{ $c->platformLabel() }}, paused - nothing is being spent. @break
                    @case('active') Running · up to {{ $inr($c->daily_budget) }} a day{{ $c->ends_on ? ' until '.$c->ends_on->format('d M Y') : '' }}. @break
                    @case('removed') Removed from {{ $c->platformLabel() }}. @break
                @endswitch
                @if ($c->remote['review'] ?? null)
                    <b class="text-ink">{{ $c->remote['review'] }}.</b>
                @endif
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if (in_array($c->status, ['draft', 'failed'], true))
                <a href="{{ route('admin.marketing.campaigns.edit', $c) }}" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">Edit</a>
                <form method="POST" action="{{ route('admin.marketing.campaigns.publish', $c) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Create paused on {{ $c->platform === 'meta' ? 'Facebook' : 'Google' }}</button>
                </form>
            @elseif ($c->status === 'paused')
                <form method="POST" action="{{ route('admin.marketing.campaigns.live', $c) }}" onsubmit="return confirm('Go live? {{ $c->platformLabel() }} will start spending up to ₹{{ number_format((float) $c->daily_budget) }} a day once the ad is approved.')">
                    @csrf
                    <button type="submit" class="rounded-lg bg-primary-500 px-4 py-2 text-sm font-semibold text-white">Go live</button>
                </form>
            @elseif ($c->status === 'active')
                <form method="POST" action="{{ route('admin.marketing.campaigns.pause', $c) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-border px-4 py-2 text-sm font-semibold text-primary-700">Pause</button>
                </form>
            @endif
            @if ($c->isPublished() && $c->status !== 'removed')
                <form method="POST" action="{{ route('admin.marketing.campaigns.sync', $c) }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-border px-3 py-2 text-sm font-semibold text-primary-700">Refresh numbers</button>
                </form>
            @endif
            @if ($c->status !== 'removed')
                <form method="POST" action="{{ route('admin.marketing.campaigns.destroy', $c) }}" onsubmit="return confirm('{{ $c->isPublished() ? 'Remove this campaign from '.$c->platformLabel().'? Its sales history stays here.' : 'Delete this draft?' }}')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-danger-600 hover:bg-danger-50">{{ $c->isPublished() ? 'Remove' : 'Delete draft' }}</button>
                </form>
            @endif
        </div>
    </section>

    @if ($c->status === 'paused' && ! $certified)
        <div class="mb-6 rounded-lg border border-honey-100 bg-honey-50 px-4 py-3 text-sm text-honey-600">
            Pharmacy certification isn't confirmed in Connections. {{ $c->platformLabel() }} may reject this ad or restrict the account - confirm you're certified before going live.
        </div>
    @endif

    <div class="list-rise mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-portal.stat label="Spent" :value="$c->isPublished() ? $inr($c->spend, 2) : '—'" :hint="($c->cpc() !== null ? $inr($c->cpc(), 2).' per click · ' : '').($c->stats_synced_at ? 'updated '.$c->stats_synced_at->diffForHumans() : 'Shows once it runs')" />
        <x-portal.stat label="Clicks" :value="$c->isPublished() ? number_format($c->clicks) : '—'" tone="mint" :hint="$c->isPublished() ? number_format($c->impressions).' views'.($c->ctr() !== null ? ' · '.$c->ctr().'% clicked' : '') : 'People who opened your site'" />
        <x-portal.stat label="Orders from this ad" :value="number_format($ordersCount)" tone="lime" :hint="$c->clicks > 0 ? round($ordersCount / $c->clicks * 100, 1).'% of clicks ordered' : 'Website orders through the ad link'" />
        <x-portal.stat label="Sales from this ad" :value="$inr($revenue)" tone="forest" :hint="$return !== null ? '₹'.number_format($return, 2).' back for every ₹1 spent' : 'Return shows once it spends'" />
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-border bg-canvas-raised p-5">
            <h3 class="mb-3 font-display text-base font-semibold">Where it runs</h3>
            @if ($c->geo_targets)
                <ul class="space-y-1.5 text-sm">
                    @foreach ($c->geo_targets as $g)
                        <li class="flex items-start justify-between gap-3">
                            <span class="font-code text-xs">{{ $g['input'] }}</span>
                            @if ($g['matched'])
                                <span class="text-right text-xs text-ink-muted">{{ $g['matched'] }}</span>
                            @else
                                <span class="badge badge-plain badge-amber">Not found - skipped</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-3 text-[11px] text-ink-muted">What {{ $c->platformLabel() }} matched each area to. Adults (18+) in these areas only.</p>
            @else
                <p class="text-sm">{{ collect($c->areas ?? [])->pluck('value')->implode(', ') }}</p>
                <p class="mt-2 text-[11px] text-ink-muted">Matched to {{ $c->platformLabel() }}'s places when it's created.</p>
            @endif

            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-border pt-4 text-sm">
                <div><dt class="text-xs text-ink-muted">Budget</dt><dd>{{ $inr($c->daily_budget) }} / day</dd></div>
                <div><dt class="text-xs text-ink-muted">Dates</dt><dd>{{ $c->starts_on->format('d M Y') }} – {{ $c->ends_on?->format('d M Y') ?? 'no end' }}</dd></div>
                <div class="col-span-2" x-data="{ copied: false }">
                    <dt class="text-xs text-ink-muted">Ad link (with tracking)</dt>
                    <dd class="mt-0.5 flex items-center gap-2">
                        <a href="{{ $c->trackedUrl() }}" target="_blank" rel="noopener" class="truncate font-code text-xs text-primary-600 underline">{{ $c->trackedUrl() }}</a>
                        <button type="button" @click="navigator.clipboard.writeText(@js($c->trackedUrl())); copied = true; setTimeout(() => copied = false, 1500)" class="rounded-md border border-border px-2 py-0.5 text-[11px] font-semibold text-primary-700" x-text="copied ? 'Copied' : 'Copy'">Copy</button>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-xl border border-border bg-canvas-raised p-5">
            <h3 class="mb-3 font-display text-base font-semibold">The ad</h3>
            @if ($c->platform === 'meta')
                <div class="overflow-hidden rounded-xl border border-black/10 bg-white text-[13px] shadow-sm">
                    <p class="whitespace-pre-line px-3 py-2.5">{{ $c->primary_text }}</p>
                    @if ($c->imageUrl())
                        <img src="{{ $c->imageUrl() }}" alt="" class="aspect-square w-full object-cover">
                    @endif
                    <div class="bg-[#f0f2f5] px-3 py-2.5">
                        <p class="font-semibold">{{ $c->headline }}</p>
                        <p class="text-[12px] text-ink-muted">{{ $c->description }}</p>
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-black/10 bg-white p-4 text-[13px] shadow-sm">
                    <p class="text-[17px] leading-snug text-[#1a0dab]">{{ implode(' | ', array_slice($c->headlines ?? [], 0, 3)) }}</p>
                    <p class="mt-1 text-ink-muted">{{ implode(' ', array_slice($c->descriptions ?? [], 0, 2)) }}</p>
                </div>
                <p class="mt-3 text-xs"><span class="text-ink-muted">Keywords:</span> {{ implode(', ', $c->keywords ?? []) }}</p>
                <p class="mt-1 text-xs"><span class="text-ink-muted">All headlines:</span> {{ implode(' · ', $c->headlines ?? []) }}</p>
            @endif
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-border bg-canvas-raised">
        <div class="px-5 py-4">
            <h3 class="font-display text-base font-semibold">Orders from this ad</h3>
            <p class="text-xs text-ink-muted">Website orders placed after clicking this ad.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wide">
                        <th class="px-5 py-2.5">Order</th>
                        <th class="px-3 py-2.5">Date</th>
                        <th class="px-3 py-2.5">Customer</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-5 py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-5 py-2.5"><a href="{{ route('admin.orders.show', $order) }}" class="font-code text-xs font-semibold text-primary-600">#{{ $order->id }}</a></td>
                            <td class="px-3 py-2.5 text-xs">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td class="px-3 py-2.5 text-xs">{{ $order->user?->name ?? '—' }}</td>
                            <td class="px-3 py-2.5"><x-portal.status-badge :status="$order->status" /></td>
                            <td class="px-5 py-2.5 text-right font-code text-xs">{{ $inr($order->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-ink-muted">No orders through this ad yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
