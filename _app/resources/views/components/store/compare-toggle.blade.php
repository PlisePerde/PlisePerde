@props(['id', 'name', 'url', 'max' => null, 'iconOnly' => false, 'large' => false])

@php($limit = $max ?? config('store.compare_limit'))

{{-- Adds or removes one product from the comparison list kept in this browser. The name of the button stays the same and aria-pressed says whether the product is on the list; a full list says so instead of failing silently. The wrapper takes no box, so the button sits like its neighbours. --}}
<div {{ $attributes->class('contents') }} x-data="storeCompareToggle({{ $limit }})" data-compare-toggle="{{ $id }}" data-compare-name="{{ $name }}" data-compare-url="{{ \App\Services\Routing\SiteUrl::relative($url) }}">
    @once
        {{-- The sentences of every toggle on the page, printed once so a long list does not repeat them. --}}
        <template data-compare-labels="{{ json_encode(['added' => __('commerce.compare.added'), 'removed' => __('commerce.compare.removed'), 'full' => __('commerce.compare.full')], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) }}"></template>
    @endonce
    @if ($iconOnly)
        <button type="button" @class(['product-card-tool' => ! $large, 'tap inline-flex size-11 shrink-0 items-center justify-center border border-border-strong bg-surface hover:bg-surface-muted active:bg-surface-sunken' => $large, 'aria-pressed:border-action-primary aria-pressed:text-action-primary']) title="{{ __('commerce.compare.toggle') }}" aria-pressed="false" aria-label="{{ __('commerce.compare.toggle') }}: {{ $name }}" x-bind:aria-pressed="selected" x-bind:aria-disabled="full" x-on:click="toggle"><x-store.icon name="scale" /></button>
    @else
        <x-store.button variant="secondary" size="sm" :title="__('commerce.compare.toggle')" aria-pressed="false" :aria-label="__('commerce.compare.toggle').': '.$name" x-bind:aria-pressed="selected" x-bind:aria-disabled="full" x-on:click="toggle">
            <x-store.icon name="scale" size="sm" />
            <span class="card-action-text min-w-0">{{ __('commerce.compare.toggle') }}</span>
        </x-store.button>
    @endif
    <p class="type-caption" role="status" x-text="message"></p>
</div>
