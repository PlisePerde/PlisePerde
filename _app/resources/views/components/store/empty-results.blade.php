@props(['query' => null, 'suggestions' => [], 'resetUrl' => null])

@php
    $description = $query !== null && $query !== '' ? __('commerce.empty_results.text', ['query' => '“'.$query.'”']) : __('commerce.empty_results.text_plain');
@endphp

{{-- No product matches: say what was searched, how to widen it, offer the way back to the whole list (empty-state frame, search-help words). A status region, so a result that appears after a filter is announced politely. --}}
<x-store.empty-state :title="__('commerce.empty_results.heading')" :description="$description" {{ $attributes->merge(['role' => 'status']) }} data-empty-results>
    <div class="flex min-w-0 flex-col items-center gap-stack">
        <ul class="type-body flex flex-col gap-list-item">
            <li>{{ __('commerce.empty_results.tip_spelling') }}</li>
            <li>{{ __('commerce.empty_results.tip_filters') }}</li>
            <li>{{ __('commerce.empty_results.tip_broader') }}</li>
        </ul>
        @if ($resetUrl !== null)
            <x-store.button variant="secondary" :href="$resetUrl">{{ __('commerce.empty_results.reset') }}</x-store.button>
        @endif
        {{ $slot }}
        @if ($suggestions !== [])
            <div class="flex min-w-0 flex-col items-center gap-title-desc">
                <h3 class="type-eyebrow">{{ __('commerce.empty_results.suggestions_heading') }}</h3>
                <ul role="list" class="flex min-w-0 flex-wrap justify-center gap-x-action gap-y-4">
                    @foreach ($suggestions as $suggestion)
                        <li class="min-w-0"><x-store.chip :href="$suggestion['url']">{{ $suggestion['name'] }}</x-store.chip></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-store.empty-state>
