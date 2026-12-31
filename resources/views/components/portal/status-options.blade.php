{{--
    A franchise's "move to" list: every status it can set. The usual next
    step is preselected so the ordinary case is still one click; once an
    order is complete there's no usual next step, so one has to be picked.
--}}
@props(['options', 'suggested' => null])

<select name="status" required aria-label="New status" {{ $attributes->merge(['class' => 'rounded-lg border border-border px-2 py-1.5 text-xs focus:border-primary-500 focus:outline-none']) }}>
    @unless (in_array($suggested, $options, true))
        <option value="" selected>Change status&hellip;</option>
    @endunless
    @foreach ($options as $option)
        <option value="{{ $option }}" @selected($option === $suggested)>Mark {{ str_replace('_', ' ', $option) }}</option>
    @endforeach
</select>
