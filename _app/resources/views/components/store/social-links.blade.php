@props(['profiles' => null, 'linkClass' => 'text-text-body hover:text-action-primary', 'boxed' => false])

@php($profiles ??= app(\App\Services\Store\SocialProfiles::class)->links())

@if ($profiles !== [])
    <ul role="list" {{ $attributes->class('flex min-w-0 flex-wrap items-center') }} data-social-links @if ($boxed) data-social-plain @endif>
        @foreach ($profiles as $profile)
            {{-- A boxed row (the dark footer) frames every network and turns white on hover instead of the network colour. A placeholder stays on the page; a real profile opens beside the shop. --}}
            @php($real = $profile['url'] !== \App\Services\Content\LinkTarget::PLACEHOLDER)
            <li><x-store.link :href="$profile['url']" :mark="false" :prefetch="false" :rel="$real ? 'me nofollow noopener' : null" :target="$real ? '_blank' : null" class="tap inline-flex items-center justify-center text-sm {{ $boxed ? 'size-9 min-h-0 border border-text-inverse/20 hover:border-text-inverse hover:text-text-inverse pointer-coarse:size-11 pointer-coarse:min-h-11' : 'min-h-11 min-w-9' }} {{ $linkClass }}" :aria-label="$profile['name']">@if ($profile['icon'])<x-store.social-icon :network="$profile['network']" :size="$boxed ? 'size-4' : 'size-3.5'" />@else{{ $profile['name'] }}@endif</x-store.link></li>
        @endforeach
    </ul>
@endif
