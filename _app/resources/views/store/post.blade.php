<x-store.layout :title="$title" :robots="$robots ?? 'index, follow'" :description="$excerpt" :canonical="$canonical" :alternates="$alternates" page-type="blog-post" :seo="$seo" :markdown-url="$markdownUrl" :json-ld="$jsonLd" :article="$article">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    {{-- Page header type B (Q-12): title, lead, then author, dates, reading time and the share action. --}}
    <x-store.page-header type="blog-post" :schema="false" :title="$title" :description="$excerpt" :breadcrumbs="$breadcrumbs">
        <p class="type-caption w-full">
            @if ($author)@if ($authorUrl)<x-store.link :href="$authorUrl" rel="author" class="tap inline-flex min-h-11 items-center underline">{{ __('store.blog.by', ['author' => $author]) }}</x-store.link>@else{{ __('store.blog.by', ['author' => $author]) }}@endif · @endif
            <time datetime="{{ $published?->toDateString() }}">{{ $published ? app(\App\Services\Localization\ShopClock::class)->displayDate($published) : '' }}</time>
            @if ($updated) · {{ __('store.blog.updated') }} <time datetime="{{ $updated->toDateString() }}">{{ app(\App\Services\Localization\ShopClock::class)->displayDate($updated) }}</time>@endif
            @if ($minutes) · {{ __('store.blog.minutes', ['count' => $minutes]) }}@endif
        </p>
        <x-store.button type="button" variant="secondary" data-shell-share>{{ __('store.pwa.share') }}</x-store.button>
    </x-store.page-header>

    <div class="container-page min-w-0">
        <x-store.toc target="#post-body" :headings="count($tocHeadings) >= 2 ? $tocHeadings : []" />
    </div>

    <article id="post-body" class="container-page section-space min-w-0">
        <div class="flex min-w-0 flex-col gap-stack">
        @if ($cover !== null)
            <img src="{{ $cover->url }}" srcset="{{ $cover->srcset }}" sizes="(min-width: 48rem) 48rem, 100vw" alt="{{ $cover->alt !== '' ? $cover->alt : $title }}" width="{{ $cover->width }}" height="{{ $cover->height }}" fetchpriority="high" decoding="async" class="aspect-[16/9] w-full object-cover">
        @endif
            <x-store.content-blocks :blocks="$blocks" anchored />
        </div>
    </article>

    @php
        $relatedItems = [];

        foreach ($relatedPosts as $related) {
            $relatedItems[] = ['href' => $related['url'], 'title' => $related['title'], 'type' => $related['category'], 'date' => $related['date']];
        }
    @endphp
    <div class="container-page section-space-bottom min-w-0">
        <div class="flex min-w-0 flex-col gap-group">
        <x-store.share-links :url="$canonical" :title="$title" :networks="['facebook', 'x', 'linkedin', 'whatsapp']" />
        @if ($author)
            <x-store.author-box :name="$author" :href="$authorUrl" :bio="$authorBio" />
        @endif
        <x-store.related-content :title="__('store.blog.related')" :items="$relatedItems" />
        </div>
    </div>

    @if ($categories !== [])
        <nav class="container-page section-space-bottom flex min-w-0 flex-col gap-title-desc" aria-labelledby="post-categories-heading">
            <h2 id="post-categories-heading" class="type-section-title">{{ __('seo.related_categories') }}</h2>
            <ul role="list" class="flex flex-wrap gap-x-6 gap-y-2">
                @foreach ($categories as $category)
                    <li><x-store.link :href="$category['url']" class="tap inline-flex min-h-11 items-center break-words underline">{{ $category['name'] }}</x-store.link></li>
                @endforeach
            </ul>
        </nav>
    @endif

    @include('store.partials.related-links', ['type' => 'post', 'id' => $relatedSourceId])

    <x-store.faq :items="$faq" />

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
