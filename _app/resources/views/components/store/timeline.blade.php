@props(['items', 'title' => null, 'highlightLast' => true, 'level' => 2, 'id' => null])

@php
    $headingId = $id ?? 'timeline-'.substr(md5((string) $title.count($items)), 0, 8);
    $itemTag = 'h'.max(2, min(6, (int) $level + 1));
    $last = count($items) - 1;
@endphp

{{-- The company history as a vertical timeline: an ordered list, one year marker per entry. It is not the order timeline, which follows one order through its states. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.timeline.label') }}" @endif {{ $attributes->class('flex min-w-0 flex-col gap-group') }} data-timeline>
    @if ($title !== null)
        <x-store.title-block :title="$title" :level="$level" :id="$headingId" />
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.timeline')" />
    @else
        <ol class="flex flex-col">
            @foreach ($items as $index => $item)
                @php($current = $highlightLast && $index === $last)
                <li class="flex min-w-0 gap-stack" data-timeline-item @if ($current) aria-current="step" @endif>
                    <p class="type-data min-w-12 shrink-0 pt-0.5 text-end text-text-strong">{{ $item['year'] }}</p>
                    <span class="flex shrink-0 flex-col items-center" aria-hidden="true">
                        <span @class(['size-3 shrink-0 border', 'border-action-primary bg-action-primary' => $current, 'border-border-strong bg-surface' => ! $current])></span>
                        @if ($index !== $last)
                            <span class="w-px grow bg-border"></span>
                        @endif
                    </span>
                    <div @class(['flex min-w-0 flex-1 flex-col gap-title-desc-tight', 'pb-group' => $index !== $last])>
                        <{{ $itemTag }} class="type-card-title break-words">{{ $item['title'] }}</{{ $itemTag }}>
                        @if (($item['text'] ?? null) !== null)
                            <p class="type-description max-w-prose">{{ $item['text'] }}</p>
                        @endif
                        @if (($item['image'] ?? null) !== null)
                            <x-store.responsive-image :image="$item['image']" :alt="$item['alt'] ?? ''" sizes="(min-width: 768px) 40vw, 80vw" loading="lazy" class="h-auto w-full max-w-sm border border-border object-cover" />
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</section>
