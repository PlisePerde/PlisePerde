@props(['items', 'id' => 'faq', 'level' => 2, 'bare' => false, 'titled' => true])

@php
    // The section anchor is the heading in the page's language ("sik-sorulan-sorular", "frequently-asked-questions"); other lists keep their own id.
    $headingId = $id === 'faq' ? \App\Services\Content\HeadingAnchors::slug(__('seo.faq')) : $id.'-heading';
    // Each question is a real heading one level under the section title, so a reader, a screen reader and a crawler can jump from question to question; the answer is the printed rich text, the same text that goes to the FAQPage data.
    $entries = array_map(static fn (array $item, int $index): array => [
        'id' => (string) ($index + 1),
        'title' => $item['question'],
        'body' => new \Illuminate\Support\HtmlString('<div class="rich-text">'.\App\Services\Content\RichText::render($item['answer']).'</div>'),
    ], array_values($items), array_keys(array_values($items)));
@endphp

{{-- The one question and answer list, an accordion of headings (design-system.md §8). bare draws the list alone, for a place that has its own heading and width; untitled keeps the section but drops its heading, for a page whose own title already names the list (the questions take the heading's level). --}}
@if ($items !== [])
    @if ($bare)
        <x-store.accordion :id="$id.'-list'" :items="$entries" :multiple="true" :level="min(6, $level + 1)" {{ $attributes }} data-faq-list />
    @elseif (! $titled)
        <section {{ $attributes->class('container-page section-space-bottom') }}>
            <x-store.faq :items="$items" :bare="true" :level="$level - 1" />
        </section>
    @else
        <section {{ $attributes->class('container-page section-space-bottom') }} aria-labelledby="{{ $headingId }}">
            <div class="flex min-w-0 flex-col gap-group">
                <x-store.title-block :title="__('seo.faq')" :level="$level" :id="$headingId" />
                <x-store.faq :items="$items" :bare="true" />
            </div>
        </section>
    @endif
@endif
