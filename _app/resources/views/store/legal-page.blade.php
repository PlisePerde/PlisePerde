<x-store.layout :title="$title" :description="$description" :canonical="$canonical" :alternates="$alternates" :markdown-url="$markdownUrl" :json-ld="$jsonLd" :seo="$seo" page-type="legal">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header :schema="false" :breadcrumbs="$breadcrumbs" :title="$title" :description="__('store.legal.version_line', ['version' => $page['version_no'], 'date' => $page['effective_at'] ? app(\App\Services\Localization\ShopClock::class)->displayDate($page['effective_at']) : '—'])" />

    <article class="container-page section-space min-w-0">
        <div class="flex min-w-0 flex-col gap-stack break-words hyphens-auto">
        <x-store.prose>{{ new \Illuminate\Support\HtmlString(app(\App\Services\Legal\LegalSectionHeadings::class)->mark($page['body'])) }}</x-store.prose>

        @if ($code === 'cookie_policy')
            <x-store.cookie-register />
        @endif

        @if ($code === 'kvkk_notice')
            <p class="type-body"><x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('privacy.request')" class="tap inline-flex min-h-11 items-center underline">{{ __('privacy_request.form.title') }}</x-store.link></p>
        @endif

        @if ($page['previous'] !== [])
            <section aria-labelledby="previous-versions" class="mt-section flex flex-col gap-title-desc border-t border-border pt-stack">
                <h2 id="previous-versions" class="type-section-title">{{ __('store.legal.previous_versions', ['title' => $title]) }}</h2>
                <ul class="type-body flex flex-col gap-list-item">
                    @foreach ($page['previous'] as $previous)
                        <li>{{ __('store.legal.version_line', ['version' => $previous['version_no'], 'date' => $previous['effective_at'] ? app(\App\Services\Localization\ShopClock::class)->displayDate($previous['effective_at']) : '—']) }}</li>
                    @endforeach
                </ul>
            </section>
        @endif
        </div>
    </article>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
