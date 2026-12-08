@props(['channels', 'message' => null])

<x-store.alert variant="danger" {{ $attributes }} data-unserved-country-contact>
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        @if ($message !== null)
            <p class="break-words">{{ $message }}</p>
        @endif
        @if ($channels !== [])
            <p class="break-words">{{ __('checkout_pricing.country_contact') }}</p>
            <ul role="list" class="flex flex-wrap gap-x-4">
                @foreach ($channels as $channel)
                    <li class="min-w-0"><x-store.link class="underline wrap-anywhere" :standalone="true" :href="$channel['url']">{{ $channel['label'] }}</x-store.link></li>
                @endforeach
            </ul>
        @endif
    </div>
</x-store.alert>
