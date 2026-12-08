@props(['name', 'role', 'bio' => null, 'image' => null, 'links' => [], 'level' => 3, 'framed' => true])

@php
    $tag = 'h'.max(2, min(6, (int) $level));
@endphp

{{-- One person of the team: a portrait (decorative: the name is written beside it), the name, the role, a short text and links to their profiles. Without a portrait the initials stand in. --}}
<article {{ $attributes->class(['flex min-w-0 flex-col gap-stack p-card', 'border border-border bg-surface' => $framed, 'card-tile' => ! $framed]) }} data-team-member>
    @if ($image !== null)
        <x-store.responsive-image :image="$image" alt="" sizes="(min-width: 1024px) 25vw, (min-width: 640px) 33vw, 50vw" loading="lazy" :class="$framed ? 'aspect-square w-full border border-border object-cover' : 'aspect-square w-full object-cover'" />
    @else
        <span @class(['flex aspect-square w-full items-center justify-center bg-surface-sunken', 'border border-border' => $framed])><x-store.avatar :name="$name" size="xl" /></span>
    @endif
    <div class="flex min-w-0 flex-col gap-title-desc-tight">
        <{{ $tag }} class="type-card-title break-words">{{ $name }}</{{ $tag }}>
        <p class="type-description">{{ $role }}</p>
        @if ($bio !== null)
            <p class="type-description pt-1">{{ $bio }}</p>
        @endif
    </div>
    @if ($links !== [])
        <ul class="mt-auto flex flex-wrap gap-2" aria-label="{{ __('corporate.team.profiles', ['name' => $name]) }}">
            @foreach ($links as $link)
                <li>
                    <x-store.link :href="$link['href']" :mark="false" class="tap inline-flex size-11 items-center justify-center text-text-strong hover:bg-surface-muted">
                        <x-store.social-icon :network="$link['network']" />
                        <span class="sr-only">{{ __('corporate.team.profile_on', ['name' => $name, 'network' => app(\App\Services\Store\Corporate\ShareUrls::class)->networkName($link['network'])]) }}</span>
                    </x-store.link>
                </li>
            @endforeach
        </ul>
    @endif
</article>
