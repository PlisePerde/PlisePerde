@php
    // The page has one heading: the first campaign or slider carries it, otherwise the page names itself above the blocks.
    $lead = array_key_first(array_filter($blocks, static fn (array $block): bool => in_array($block['type'], ['campaign', \App\Services\Content\HomeSliderBlock::TYPE], true)));
@endphp
@if ($lead === null)
    <h1 class="type-display max-w-(--container-prose) break-words">{{ $slogan ?? $brand }}</h1>
@endif
@foreach ($blocks as $index => $block)
    {{-- The article closes the page, below the questions (home.blade.php). --}}
    @continue($block['type'] === 'article' || ! in_array($block['type'], \App\Services\Content\HomeBlocks::TYPES, true))
    @include('store.home-blocks.'.$block['type'], ['block' => $block, 'number' => sprintf('%02d', $index + 1), 'isLead' => $index === $lead])
@endforeach
