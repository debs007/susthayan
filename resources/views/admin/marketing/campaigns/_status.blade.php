@php
    $endedLive = $campaign->status === 'active' && $campaign->ends_on && $campaign->ends_on->lt(today());
    [$tone, $label] = match (true) {
        $endedLive => ['badge-sage', 'Ended'],
        $campaign->status === 'active' => ['badge-emerald', 'Live'],
        $campaign->status === 'paused' => ['badge-amber', 'Paused'],
        $campaign->status === 'failed' => ['badge-red', 'Needs attention'],
        $campaign->status === 'removed' => ['badge-sage', 'Removed'],
        default => ['badge-sage', 'Draft'],
    };
@endphp
<span class="badge badge-plain badge-dot {{ $tone }} {{ $campaign->status === 'active' && ! $endedLive ? 'badge-live' : '' }}">{{ $label }}</span>
