<x-store.layout :title="$title" :description="__('contact_page.intro')" :canonical="$canonical" :alternates="$alternates" store-page="contact" page-type="content" :json-ld="$jsonLd">
    <x-slot:header>
        <x-store.header :alternates="$alternates" />
    </x-slot:header>

    <x-store.page-header type="content" :title="$title" :description="__('contact_page.intro')" :breadcrumbs="$breadcrumbs" :schema="false" />

    <section class="container-page section-space grid min-w-0 grid-cols-1 gap-group lg:grid-cols-2 lg:gap-8">
        <div class="flex min-w-0 flex-col gap-group">
            @if ($links !== [])
                <ul role="list" class="card-grid grid grid-cols-1" data-contact-links>
                    @foreach ($links as $link)
                        <li class="card-tile min-w-0">
                            <x-store.link :href="$link['url']" rel="noopener" :mark="false" class="tap flex min-h-11 min-w-0 flex-col gap-title-desc-tight p-card hover:text-action-primary active:bg-surface-sunken">
                                <span class="type-eyebrow">{{ __('contact_page.channels.'.$link['key']) }}</span>
                                <span class="type-card-title wrap-anywhere">{{ $link['label'] }}@include('partials.external-mark', ['url' => $link['url']])</span>
                            </x-store.link>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div>
                <x-store.button variant="primary" :href="$appointmentUrl">{{ __('contact_page.appointment') }}</x-store.button>
            </div>
        </div>

        <x-store.shop-location :heading="$title">
            @if ($info)
                <p class="type-description">{{ $info }}</p>
            @endif
        </x-store.shop-location>

        <div class="max-w-2xl min-w-0 lg:col-span-2"><livewire:store.contact-form /></div>
    </section>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
