@props(['url', 'title', 'networks' => ['facebook', 'x', 'linkedin', 'whatsapp', 'email'], 'heading' => null])

@php
    $shares = app(\App\Services\Store\Corporate\ShareUrls::class);
    $links = $shares->for($url, $title, $networks);
    $config = [
        'url' => $url,
        'title' => $title,
        'messages' => ['copied' => __('corporate.share.copied'), 'failed' => __('corporate.share.failed')],
    ];
@endphp

{{-- Share a page without a third-party script: the system share sheet where the browser has one, a copied link, and plain links to the networks. The result of copying is said in a live region. --}}
<div x-data="storeShareLinks(@js($config))" {{ $attributes->class('flex min-w-0 flex-col gap-action') }} data-share-links>
    <p class="type-eyebrow">{{ $heading ?? __('corporate.share.title') }}</p>
    <ul class="flex flex-wrap gap-2">
        <li x-cloak x-show="canShare"><x-store.button variant="secondary" x-on:click="share"><x-store.icon name="share" size="sm" />{{ __('corporate.share.native') }}</x-store.button></li>
        <li><x-store.button variant="secondary" x-on:click="copy"><x-store.icon name="link" size="sm" />{{ __('corporate.share.copy') }}</x-store.button></li>
        @foreach ($links as $network => $link)
            <li>
                <x-store.button variant="secondary" :href="$link['href']" :mark="false">
                    @if ($link['icon'] !== null)
                        <x-store.icon :name="$link['icon']" size="sm" />
                    @else
                        <x-store.social-icon :network="$network" size="size-4" />
                    @endif
                    <span class="sr-only">{{ __('corporate.share.on', ['network' => $shares->networkName($network)]) }}</span><span aria-hidden="true">{{ $shares->networkName($network) }}</span>
                </x-store.button>
            </li>
        @endforeach
    </ul>
    <p class="type-caption" role="status" x-text="status"></p>
</div>
