@props(['label', 'color' => null, 'image' => null, 'selected' => false, 'disabled' => false])

@php($captioned = $slot->isNotEmpty())
@php($frame = $selected ? 'border-action-primary outline-2 outline-offset-2 outline-selected-indicator' : 'border-border-strong')

{{-- A colour or a picture of a material. The slot adds a caption under it (sold out, price effect); the label stays the spoken name. A blocked one is struck through with a light and a dark line, visible on any colour or picture. --}}
<button
    type="button"
    aria-pressed="{{ $selected ? 'true' : 'false' }}"
    @if ($disabled) aria-disabled="true" @endif
    {{ ($disabled ? $attributes->except(['wire:click']) : $attributes)->class(['tap inline-flex items-center justify-center active:bg-surface-sunken', 'size-11' => ! $captioned, 'relative min-h-11 min-w-11 flex-col gap-title-desc-tight' => $captioned, 'cursor-not-allowed' => $disabled]) }}
>
    <span class="relative block size-7 shrink-0">
        @if ($image !== null)
            <img src="{{ $image->thumb }}" srcset="{{ $image->srcset }}" sizes="28px" alt="" width="28" height="28" loading="lazy" decoding="async" @class(['size-7 border object-cover '.$frame, 'state-muted' => $disabled])>
        @else
            <svg aria-hidden="true" viewBox="0 0 28 28" @class(['size-7 border '.$frame, 'state-muted' => $disabled])>
                <rect width="28" height="28" fill="{{ $color }}" />
            </svg>
        @endif
        @if ($disabled)
            <svg aria-hidden="true" viewBox="0 0 28 28" class="absolute inset-0 size-7" data-swatch-blocked>
                <path d="M0 28 L28 0" class="stroke-surface" stroke-width="5" />
                <path d="M0 28 L28 0" class="stroke-mark-strong" stroke-width="2" />
            </svg>
        @endif
    </span>
    {{ $slot }}
    <span class="sr-only">{{ $label }}</span>
</button>
