@props(['name', 'role' => null, 'bio' => null, 'avatar' => null, 'href' => null, 'links' => []])

{{-- The author of an article: avatar, name, role, a short bio and links. The name links to the author's page when there is one. --}}
<aside aria-label="{{ __('corporate.author.label') }}" {{ $attributes->class('flex min-w-0 flex-col gap-stack border border-border bg-surface-muted p-card sm:flex-row') }} data-author-box>
    <span aria-hidden="true"><x-store.avatar :name="$name" :src="$avatar" size="lg" /></span>
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        <p class="type-eyebrow">{{ __('corporate.author.written_by') }}</p>
        <p class="type-card-title break-words">
            @if ($href !== null)
                <x-store.link :href="$href" class="tap inline-flex max-w-full items-center underline">{{ $name }}</x-store.link>
            @else
                {{ $name }}
            @endif
        </p>
        @if ($role !== null)
            <p class="type-caption">{{ $role }}</p>
        @endif
        @if ($bio !== null)
            <p class="type-description break-words">{{ $bio }}</p>
        @endif
        @if ($links !== [])
            <ul class="flex flex-wrap gap-2" aria-label="{{ __('corporate.team.profiles', ['name' => $name]) }}">
                @foreach ($links as $link)
                    <li>
                        <x-store.link :href="$link['href']" :mark="false" class="tap inline-flex size-11 items-center justify-center text-text-strong hover:bg-surface">
                            <x-store.social-icon :network="$link['network']" />
                            <span class="sr-only">{{ __('corporate.team.profile_on', ['name' => $name, 'network' => app(\App\Services\Store\Corporate\ShareUrls::class)->networkName($link['network'])]) }}</span>
                        </x-store.link>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</aside>
