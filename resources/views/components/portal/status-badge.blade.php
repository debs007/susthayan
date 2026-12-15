@props(['status'])

@php
    $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

    // One colour per stage, all from the green family except the two
    // "needs attention" (amber) and "failed/stopped" (red) states.
    [$tone, $live] = match ($value) {
        'confirmed', 'pending_approval', 'pending', 'open' => ['badge-amber', true],
        'preparing', 'approved', 'processing', 'scheduled' => ['badge-mint', false],
        'ready_for_dispatch', 'out_for_delivery', 'in_transit', 'generated' => ['badge-lime', true],
        'delivered', 'picked_up', 'completed', 'paid', 'verified', 'resolved', 'released', 'success' => ['badge-emerald', false],
        'cancelled', 'refunded', 'rejected', 'failed' => ['badge-red', false],
        default => ['badge-sage', false],
    };
@endphp

<span {{ $attributes->class(['badge badge-dot', $tone, 'badge-live' => $live]) }}>{{ str_replace('_', ' ', $value) }}</span>
