@props(['items', 'title' => null, 'grayscale' => true, 'layout' => 'grid', 'level' => 2])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
    $headingId = 'partners-'.substr(md5((string) $title.count($items)), 0, 8);
    $scroll = $layout === 'scroll';
    $logoClasses = 'h-10 w-auto max-w-full object-contain'.($grayscale ? ' grayscale opacity-80' : '');
@endphp

{{-- A wall of partner or reference logos. The alt text is the partner's name, so a linked logo has a name and a plain one is read as an image; a partner without a logo is written out. --}}
<section @if ($title !== null) aria-labelledby="{{ $headingId }}" @else aria-label="{{ __('corporate.partners') }}" @endif {{ $attributes->class('flex flex-col gap-6') }} data-partner-logos="{{ $layout }}" data-grayscale="{{ $grayscale ? 'true' : 'false' }}">
    @if ($title !== null)
        <{{ $tag }} id="{{ $headingId }}" class="type-section-title break-words">{{ $title }}</{{ $tag }}>
    @endif
    @if ($items === [])
        <x-store.empty-state :title="__('corporate.empty.title')" :description="__('corporate.empty.partners')" />
    @else
        {{-- The strip scrolls in a box of its own that the keyboard reaches; the list inside keeps its list meaning. --}}
        <div @class(['relative snap-x overflow-x-auto' => $scroll]) @if ($scroll) tabindex="0" role="group" aria-label="{{ __('corporate.scroll_sideways') }}" @endif>
        <ul role="list" @class(['card-grid', 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5' => ! $scroll, 'flex' => $scroll])>
            @foreach ($items as $item)
                <li @class(['card-tile flex min-w-0 items-center justify-center p-4', 'w-2/5 shrink-0 snap-start sm:w-1/4' => $scroll])>
                    @if (($item['href'] ?? null) !== null)
                        <x-store.link :href="$item['href']" class="tap inline-flex max-w-full min-w-11 items-center justify-center gap-1" :mark="false">
                            @if (($item['image'] ?? null) !== null)
                                <x-store.responsive-image :image="$item['image']" :alt="$item['name']" sizes="160px" loading="lazy" :class="$logoClasses" />
                            @else
                                <span class="min-w-0 text-sm font-medium wrap-anywhere text-text-strong">{{ $item['name'] }}</span>
                            @endif
                        </x-store.link>
                    @elseif (($item['image'] ?? null) !== null)
                        <x-store.responsive-image :image="$item['image']" :alt="$item['name']" sizes="160px" loading="lazy" :class="$logoClasses" />
                    @else
                        <span class="min-w-0 text-sm font-medium wrap-anywhere text-text-strong">{{ $item['name'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        </div>
    @endif
</section>
