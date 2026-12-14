<x-store.layout :title="$title" robots="index, follow" :description="$summary" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" page-type="page" :seo="$seo" :json-ld="$jsonLd">

    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :title="$title" :description="$summary" :breadcrumbs="$breadcrumbs" />

    @if ($blocks !== [])
        <div class="container-page section-space-bottom min-w-0" data-blog-category-intro>
            <div class="flex min-w-0 flex-col gap-stack">
                <x-store.content-blocks :blocks="$blocks" />
            </div>
        </div>
    @endif

    <div class="container-page section-space-bottom flex min-w-0 flex-wrap items-start gap-group lg:gap-x-10">
        <x-store.blog-sidebar :action="$searchAction" :name="$searchName" :categories="$categoryCards" :all-url="$blog['url']" :current="$currentPath" />
        <section class="flex min-w-0 flex-1 basis-96 flex-col gap-group" aria-labelledby="category-posts-heading" data-blog-category-posts>
            <x-store.title-block :title="__('blog.posts_of', ['category' => $title])" :level="2" id="category-posts-heading" />
            <x-store.post-list :items="$items" :columns="3" />
            <x-store.pagination :paginator="$paginator" :first-url="$firstUrl" append="[data-post-list]" />
        </section>
    </div>

    @include('store.partials.blog-next-step', ['next' => $next])

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
