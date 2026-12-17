{{-- One answer the FAQ search found, and the page it stands on (spec 097). --}}
<div class="flex min-w-0 flex-col gap-3">
    <div class="rich-text">{{ \App\Services\Content\RichText::render($answer) }}</div>
    <p class="type-caption flex min-w-0 flex-wrap items-center gap-x-1.5 text-text-muted" data-faq-source>
        <span>{{ __('faq_finder.search.source') }}</span>
        <x-store.link :href="$url" class="inline-flex min-w-0 items-center gap-1 break-words text-text-strong underline underline-offset-2">{{ $page }}<x-store.icon name="arrow-right" size="xs" /></x-store.link>
    </p>
</div>
