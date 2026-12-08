@props(['members', 'title' => null, 'columns' => 4, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'team-'.substr(md5((string) $title.count($members)), 0, 8);
    // Two to a row only while both keep a readable width, so a narrow phone or large text never squeezes a portrait.
    $widths = [2 => 'grid-cols-1 sm:grid-cols-2', 3 => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3', 4 => 'store-grid lg:grid-cols-4'];
@endphp

{{-- The team as a grid of people, one tile each; each person is an article with its own heading one level below the section heading. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.team.label') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-team-grid>
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($members === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.team')" />
    @else
        <ul class="card-grid grid {{ $widths[$columns] ?? $widths[4] }}">
            @foreach ($members as $member)
                <li class="flex min-w-0">
                    <x-store.team-member class="w-full" :framed="false" :name="$member['name']" :role="$member['role']" :bio="$member['bio'] ?? null" :image="$member['image'] ?? null" :links="$member['links'] ?? []" :level="$level + 1" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
