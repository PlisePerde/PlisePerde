@props(['option', 'locale', 'picture' => null])

{{-- What the chosen fabric is: its photo to enlarge, composition, light, wet areas and care (W-07, W-08). --}}
@php($facts = array_filter([
    __('wizard_details.composition') => $option->translated('composition', $locale),
    __('wizard_details.light') => $option->light_transmission_key === null ? null : __('listing.light_labels.'.$option->light_transmission_key->value),
    __('wizard_details.wet_area') => $option->is_wet_area_suitable ? __('wizard_details.yes') : null,
    __('wizard_details.care_text') => \App\Services\Content\RichText::plain($option->translated('care_text', $locale)),
], filled(...)))
@if ($picture !== null || $facts !== [])
    <div {{ $attributes->class('flex min-w-0 flex-wrap items-start gap-stack border border-border p-card-compact') }} data-fabric-facts>
        @if ($picture !== null)
            <x-store.zoomable :picture="$picture" :alt="$option->translatedOrDefault('name', $locale) ?? $option->value_key" class="w-32 max-w-full" />
        @endif
        @if ($facts !== [])
            <dl class="type-body flex min-w-0 flex-1 basis-48 flex-col gap-list-item">
                @foreach ($facts as $term => $fact)
                    <div class="flex min-w-0 flex-wrap gap-x-2"><dt class="type-label text-text-strong">{{ $term }}:</dt><dd class="min-w-0 whitespace-pre-line break-words">{{ $fact }}</dd></div>
                @endforeach
            </dl>
        @endif
    </div>
@endif
