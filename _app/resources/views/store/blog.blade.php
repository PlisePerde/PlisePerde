<x-store.layout :title="__('store.blog.title')" :description="$description ?? $intro" :robots="$robots ?? 'index, follow'" :canonical="$canonical" :alternates="$alternates" store-page="blog" page-type="blog" :seo="$seo" :json-ld="$jsonLd" :feed-url="$jsonLd === null ? null : app(\App\Services\Content\BlogFeed::class)->url(app()->getLocale())">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :title="__('store.blog.heading')" :description="$intro" />

    <div class="container-page section-space flex min-w-0 flex-wrap items-start gap-group lg:gap-x-10">
        <x-store.blog-sidebar :action="$searchAction" :name="$searchName" :search="$search" :categories="$categoryCards" :all-url="$firstUrl" />
        <div class="flex min-w-0 flex-1 basis-96 flex-col gap-group">
            @if ($startHere !== [])
                <section class="flex min-w-0 flex-col gap-group" aria-labelledby="blog-start-heading" data-blog-start>
                    <x-store.title-block :title="__('blog.start')" :level="2" id="blog-start-heading" />
                    <x-store.post-list :items="$startHere" :priority-first="true" :columns="3" />
                </section>
            @endif

            @if ($items === [])
                <x-store.empty-state :title="$isFiltered ? __('blog.no_match') : __('store.blog.empty')" />
            @else
                <section class="flex min-w-0 flex-col gap-group" aria-labelledby="blog-posts-heading" data-blog-posts>
                    <x-store.title-block :title="$isFiltered ? __('blog.results') : __('blog.all_posts')" :level="2" id="blog-posts-heading" />
                    <x-store.post-list :items="$items" :priority-first="$startHere === []" :columns="3" />
                    @if ($paginator !== null)
                        <x-store.pagination :paginator="$paginator" :first-url="$firstUrl" append="[data-post-list]" />
                    @endif
                </section>
            @endif
        </div>
    </div>

    @if ($trust !== null)
        <section class="container-page section-space-bottom" aria-labelledby="blog-trust-title" data-blog-trust>
            <x-store.info-panel id="blog-trust" :title="$trust['title'] ?? __('blog.trust')" icon="check-badge" :level="2">
                <p>{{ $trust['text'] }}</p>
            </x-store.info-panel>
        </section>
    @endif

    @if (($lowerText ?? null) !== null)
        <x-store.folded-article name="blog-guide" class="container-page section-space-bottom min-w-0" :title="__('store.blog.guide_title')" :minutes="$lowerText['minutes']" :anchors="$lowerText['anchors']" :levels="['h3']">
            <x-store.prose class="category-guide">{{ new \Illuminate\Support\HtmlString($lowerText['html']) }}</x-store.prose>
        </x-store.folded-article>
    @endif

    @include('store.partials.blog-next-step', ['next' => $next])

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
