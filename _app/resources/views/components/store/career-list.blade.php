@props(['jobs', 'title' => null, 'filterable' => true, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'careers-'.substr(md5((string) $title.count($jobs)), 0, 8);
    $departments = array_values(array_unique(array_filter(array_column($jobs, 'department'))));
    $filters = $filterable && count($departments) > 1;
    $total = count($jobs);
@endphp

{{-- Open positions with optional department chips. The chips are toggle buttons that need script, so they stay hidden without it; the count of shown positions is a polite live region. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.careers.label') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} @if ($filters) x-data="storeCareerFilter(@js(['message' => __('corporate.careers.showing', ['count' => ':count'])]))" @endif data-career-list>
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($filters)
        <div x-cloak class="flex min-w-0 flex-col gap-title-desc">
            <ul class="flex flex-wrap gap-x-2 gap-y-4" aria-label="{{ __('corporate.careers.filter_label') }}">
                <li><x-store.chip data-filter="all" :selected="true" x-on:click="select">{{ __('corporate.careers.all') }}</x-store.chip></li>
                @foreach ($departments as $department)
                    <li><x-store.chip data-filter="{{ $department }}" x-on:click="select">{{ $department }}</x-store.chip></li>
                @endforeach
            </ul>
            <p class="type-caption" role="status" x-text="status">{{ __('corporate.careers.showing', ['count' => $total]) }}</p>
        </div>
    @endif
    @if ($jobs === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.careers')" />
    @else
        <ul class="flex flex-col gap-stack">
            @foreach ($jobs as $job)
                <li data-career="{{ $job['department'] ?? '' }}">
                    <x-store.career-card :title="$job['title']" :department="$job['department'] ?? null" :location="$job['location'] ?? null" :type="$job['type'] ?? null" :posted-at="$job['postedAt'] ?? null" :summary="$job['summary'] ?? null" :href="$job['href'] ?? null" :closed="$job['closed'] ?? false" :level="$level + 1" />
                </li>
            @endforeach
        </ul>
        @if ($filters)
            <div data-career-empty hidden><x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.careers_filtered')" /></div>
        @endif
    @endif
</section>
