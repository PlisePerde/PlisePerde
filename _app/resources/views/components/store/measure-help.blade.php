@props(['help'])

@php
    $short = $help['clearance'] !== null && $help['short'];
    $warning = $short ? __('wizard_details.clearance_short', ['min' => $help['minimum']]) : null;
@endphp

{{-- How to measure for one chosen value: its drawing, its words and, when it needs room, the question about that room (W-04…W-06). The warning belongs to the field it is about. --}}
<div {{ $attributes->class('flex min-w-0 flex-col gap-stack border border-border p-card-compact') }} data-measure-help>
    <p class="type-label break-words text-text-strong">{{ __('wizard_details.how_to_measure_for', ['name' => $help['name']]) }}</p>
    @if ($help['drawing'] !== null)
        <x-store.zoomable :picture="$help['drawing']" :alt="__('wizard_details.how_to_measure_for', ['name' => $help['name']])" class="w-full" />
    @endif
    @if ($help['text'] !== null)
        <div class="rich-text max-w-(--container-prose)">{{ \App\Services\Content\RichText::render($help['text']) }}</div>
    @endif
    @if ($help['clearance'] !== null)
        <div class="max-w-xs" @if ($short) data-clearance-warning @endif>
            <x-store.field name="clearance-{{ $help['id'] }}" :label="$help['clearance']" :hint="__('wizard_details.clearance_input')" :error="$warning">
                <x-store.input name="clearance-{{ $help['id'] }}" type="text" inputmode="numeric" autocomplete="off" maxlength="4" wire:model.live.debounce.400ms="clearances.{{ $help['id'] }}" :hint="__('wizard_details.clearance_input')" :error="$warning" />
            </x-store.field>
        </div>
    @endif
</div>
