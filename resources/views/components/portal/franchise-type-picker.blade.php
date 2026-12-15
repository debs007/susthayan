@props(['value' => 'standard'])

@php $selected = old('type', $value ?: 'standard'); @endphp

{{-- Two selectable cards; the chosen one carries the green ring. --}}
<div class="grid gap-3 sm:grid-cols-2">
    @foreach ([
        'standard' => ['Franchise', 'Keeps real stock. Restocks by raising purchase orders to suppliers. Can only sell what it has.'],
        'super' => ['Super franchise', 'Every catalogue product is always in stock - nothing to restock, no purchase orders. Everything else works the same.'],
    ] as $type => [$label, $help])
        <label class="card-lift relative flex cursor-pointer gap-3 rounded-xl border border-border bg-white/60 p-4 transition has-[:checked]:border-primary-400 has-[:checked]:bg-primary-50/70 has-[:checked]:shadow-[0_0_0_3px_rgb(15_145_99/0.14)]">
            <input type="radio" name="type" value="{{ $type }}" @checked($selected === $type) class="mt-1">
            <span>
                <span class="flex items-center gap-2 font-medium">
                    {{ $label }}
                    @if ($type === 'super')
                        <span class="badge badge-lime">Always stocked</span>
                    @endif
                </span>
                <span class="mt-1 block text-xs text-ink-muted">{{ $help }}</span>
            </span>
        </label>
    @endforeach
</div>
@error('type')
    <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
@enderror
