{{--
    Segmented tab bar with a sliding indicator. Reads/writes `tab` from
    the surrounding x-data scope, so the page owns the state and its
    panels can x-show on it:

        <div x-data="{ tab: '{{ $tab }}' }">
            <x-portal.tabs :tabs="['a' => ['label' => 'A', 'count' => 3], ...]" :active="$tab" />
            <div x-show="tab === 'a'">...</div>
        </div>

    The active tab is also written to ?tab= (without a reload) so a
    refresh or a shared link lands on the same tab. A page with two tab
    sets passes its own `model` (the x-data variable) and `param`.
--}}
@props(['tabs', 'active', 'model' => 'tab', 'param' => 'tab'])

@php
    $keys = array_keys($tabs);
    $activeIndex = max(array_search($active, $keys, true), 0);
    $count = count($keys);
@endphp

<div {{ $attributes->class(['tabbar']) }} role="tablist">
    <span
        class="tabbar-indicator"
        style="width: calc((100% - 0.6rem) / {{ $count }}); transform: translateX({{ $activeIndex * 100 }}%);"
        :style="{ transform: 'translateX(' + (@js($keys).indexOf({{ $model }}) * 100) + '%)' }"
        aria-hidden="true"
    ></span>

    @foreach ($tabs as $key => $meta)
        <button
            type="button"
            role="tab"
            class="tabbar-tab"
            aria-selected="{{ $key === $active ? 'true' : 'false' }}"
            :aria-selected="({{ $model }} === '{{ $key }}').toString()"
            @click="{{ $model }} = '{{ $key }}'; const u = new URL(window.location.href); u.searchParams.set('{{ $param }}', '{{ $key }}'); history.replaceState(null, '', u)"
        >
            <span class="truncate">{{ $meta['label'] }}</span>
            @if (($meta['count'] ?? 0) > 0)
                <span class="count-badge {{ ($meta['live'] ?? false) ? 'count-badge-live' : 'count-badge-muted' }}" title="{{ $meta['countLabel'] ?? 'pending' }}">{{ $meta['count'] > 99 ? '99+' : $meta['count'] }}</span>
            @endif
        </button>
    @endforeach
</div>
