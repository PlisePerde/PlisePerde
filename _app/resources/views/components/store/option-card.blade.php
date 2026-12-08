@props(['name', 'description' => null, 'image' => null, 'colour' => null, 'effect' => null, 'soldOut' => false, 'selected' => false, 'disabled' => false])

{{-- A value shown with its picture and description (display mode "card"). A blocked value stays focusable like the pill; the server refuses it when it is pressed. --}}
<button
    type="button"
    aria-pressed="{{ $selected ? 'true' : 'false' }}"
    @if ($disabled) aria-disabled="true" @endif
    {{ ($disabled ? $attributes->except(['wire:click']) : $attributes)->class([
        'tap flex h-full w-full min-w-0 flex-col border bg-surface text-start text-text-strong',
        'border-action-primary outline-2 -outline-offset-2 outline-selected-indicator' => $selected,
        'border-border-subtle hover:border-border-emphasis active:bg-surface-sunken' => ! $selected && ! $disabled,
        'cursor-not-allowed border-border-subtle opacity-60' => $disabled,
    ]) }}
>
    @if ($image !== null)
        <img src="{{ $image->url }}" srcset="{{ $image->srcset }}" sizes="(min-width: 768px) 12rem, 45vw" alt="" width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy" decoding="async" class="aspect-4/3 w-full border-b border-border object-cover">
    @elseif ($colour !== null)
        <svg aria-hidden="true" viewBox="0 0 4 3" preserveAspectRatio="none" class="aspect-4/3 w-full border-b border-border"><rect width="4" height="3" fill="{{ $colour }}" /></svg>
    @endif
    <span class="flex min-w-0 flex-col gap-title-desc-tight break-words p-card-compact">
        <span class="type-card-title">{{ $name }}</span>
        @if (filled($description))
            <span class="type-body whitespace-pre-line" data-option-description>{{ $description }}</span>
        @endif
        @if ($soldOut)
            <span class="type-eyebrow" data-sold-out>{{ __('wizard.sold_out') }}</span>
        @elseif ($effect !== null)
            <span class="type-data text-text-body" data-price-effect>{{ $effect }}</span>
        @endif
    </span>
</button>
