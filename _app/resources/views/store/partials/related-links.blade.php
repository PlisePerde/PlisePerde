{{-- Variables: $type and $id, the page the block ends. The related pages of a product, category, page or post (ADR-0789): at most three links chosen for this page, written
     as their targets' own names, shown only while there is at least one. --}}

@php
    $links = app(\App\Services\Content\RelatedLinks\RelatedLinkSets::class)->for((string) $type, (int) $id, app()->getLocale());
@endphp

@if ($links !== [])
    <aside class="container-page section-space-bottom flex min-w-0 flex-col gap-title-desc" aria-labelledby="related-links-heading" data-related-links>
        <h2 id="related-links-heading" class="type-section-title">{{ __('related_links.title') }}</h2>
        <nav aria-label="{{ __('related_links.label') }}">
            <ul role="list" class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($links as $link)
                    <li><x-store.link :href="$link->url" class="tap inline-flex min-h-11 items-center break-words underline">{{ $link->name }}</x-store.link></li>
                @endforeach
            </ul>
        </nav>
    </aside>
@endif
