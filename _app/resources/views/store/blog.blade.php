<x-store.layout :title="__('store.blog.title')" :description="$description ?? __('store.blog.intro')" :robots="$robots ?? 'index, follow'" :canonical="$canonical" :alternates="$alternates" store-page="blog" page-type="blog" :seo="$seo" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="blog" :title="__('store.blog.title')" :description="__('store.blog.intro')" />

    <section class="container-page section-space flex min-w-0 flex-col gap-group">
        @if ($items !== [] || $isFiltered)
            <x-store.blog-tools :action="$searchAction" :name="$searchName" :search="$search" :topics="$topics" :filtered="$isFiltered" />
        @endif
        @if ($items === [])
            <x-store.empty-state :title="$isFiltered ? __('blog.no_match') : __('store.blog.empty')" />
        @else
            <x-store.post-list :items="$items" />
            @if ($paginator !== null)
                <x-store.pagination :paginator="$paginator" :first-url="$firstUrl" append="[data-post-list]" />
            @endif
        @endif
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
