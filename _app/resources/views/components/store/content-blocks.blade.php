@props(['blocks', 'anchored' => false, 'level' => 1, 'base' => 2])

@php
    // Headings, paragraphs and lists that follow each other share one prose column, so editor text keeps its own rhythm.
    $groups = [];
    $anchors = $anchored ? \App\Services\Content\HeadingAnchors::of($blocks) : [];
    $anchorIndex = 0;
    // The last heading above a block (level: the heading of the place the blocks sit in): a question list sits one level under it.
    $headingLevel = $level;
    // base: the tag of a main heading block; a dialog passes 3 so its text stays out of the page's h2 outline (SEO-05c).
    $base = max(2, min(5, (int) $base));

    foreach ($blocks as $block) {
        $textual = in_array($block['type'], ['heading', 'paragraph', 'list'], true);
        $last = array_key_last($groups);

        if ($textual && $last !== null && $groups[$last]['textual']) {
            $groups[$last]['blocks'][] = $block;
        } else {
            $groups[] = ['textual' => $textual, 'blocks' => [$block]];
        }
    }
@endphp

<div {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} data-content-blocks>
    @foreach ($groups as $group)
        @if ($group['textual'])
            <x-store.prose>
                @foreach ($group['blocks'] as $block)
                    @if ($block['type'] === 'heading')
                        @php($anchor = $anchors[$anchorIndex++] ?? null)
                        @php($headingLevel = $block['level'] === 3 ? $base + 1 : $base)
                        @if ($block['level'] === 3)
                            <h{{ $headingLevel }} class="type-card-title"@if ($anchor) id="{{ $anchor['id'] }}"@endif>{{ $block['text'] }}</h{{ $headingLevel }}>
                        @else
                            <h{{ $headingLevel }} class="type-section-title"@if ($anchor) id="{{ $anchor['id'] }}"@endif>{{ $block['text'] }}</h{{ $headingLevel }}>
                        @endif
                    @elseif ($block['type'] === 'paragraph')
                        {{ \App\Services\Content\RichText::render($block['text']) }}
                    @elseif ($block['ordered'])
                        <ol>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ol>
                    @else
                        <ul>@foreach ($block['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                    @endif
                @endforeach
            </x-store.prose>
        @else
            @php($block = $group['blocks'][0])
            @switch($block['type'])
                @case('table')
                    <x-store.data-table :caption="$block['caption'] ?? __('ds2_pages.content.table')" :columns="array_values($block['columns'])" :rows="array_map(array_values(...), array_values($block['rows']))" :sticky="true" />
                    @break
                @case('video')
                    <x-store.video-block :block="$block" />
                    @break
                @case('download')
                    <x-store.download-block :block="$block" />
                    @break
                @case('image')
                    @if ($block['image'] !== null)
                        <figure class="flex min-w-0 flex-col gap-title-desc" data-figure-block>
                            <x-store.responsive-image :image="$block['image']" :alt="$block['alt']" sizes="(min-width: 768px) 720px, 100vw" loading="lazy" class="h-auto max-w-full" />
                            @isset($block['caption'])
                                <figcaption class="type-caption">{{ $block['caption'] }}</figcaption>
                            @endisset
                        </figure>
                    @endif
                    @break
                @case('image_text')
                    <x-store.image-text :block="$block" />
                    @break
                @case('contact')
                    @isset($block['title'])
                        <h{{ $base }} class="type-section-title">{{ $block['title'] }}</h{{ $base }}>
                        @php($headingLevel = $base)
                    @endisset
                    <x-store.contact-card :card="$block" />
                    @break
                @case('faq')
                    <x-store.faq :items="$block['items']" :bare="true" :level="$headingLevel" />
                    @break
            @endswitch
        @endif
    @endforeach
</div>
