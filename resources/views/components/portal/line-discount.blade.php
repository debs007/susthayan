{{-- "10% off (-₹12.00)" under an order line, when that medicine was discounted. --}}
@props(['item'])

@if ((float) $item->discount_amount > 0)
    <span {{ $attributes->merge(['class' => 'text-xs font-medium text-success-600']) }}>
        @if ($item->discount_percentage !== null)
            {{ rtrim(rtrim(number_format($item->discount_percentage, 2), '0'), '.') }}% off (-₹{{ number_format($item->discount_amount, 2) }})
        @else
            Discount -₹{{ number_format($item->discount_amount, 2) }}
        @endif
    </span>
@endif
