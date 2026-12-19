@php
    $count = count($videos);
@endphp
@if ($count === 0)
    <section class="container-page section-space-bottom min-w-0" data-video-empty>
        <p class="type-body border border-border bg-surface p-card">{{ __('video_page.empty') }}</p>
    </section>
    @php return; @endphp
@endif
{{-- The video hall (spec 110): the chosen video on a 16:9 screen with its words beside it, and every video as a cover below. Nothing of a provider loads with the page: a press on the cover builds the player (the file plays in the page's own video element). Without the script the cover is a link to the video, and the cards are links too. --}}
<section class="container-page section-space-bottom min-w-0" aria-label="{{ __('video_page.player') }}" x-data="videoHall" data-video-hall>
    <div class="flex min-w-0 flex-col gap-group">
        @foreach ($videos as $video)
            <article id="video-{{ $video['id'] }}" class="video-panel grid min-w-0 grid-cols-1 gap-group lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] lg:items-start" @unless ($loop->first) hidden @endunless data-video-panel="{{ $video['id'] }}">
                <div class="video-screen relative min-w-0 border border-border bg-surface-inverse" data-video-screen>
                    <a href="{{ $video['watch'] }}" @if ($video['embed'] === null && $video['file'] !== null) data-file="{{ $video['file'] }}" data-mime="{{ $video['mime'] }}" @endif @if ($video['embed'] !== null) data-embed="{{ $video['embed'] }}" @endif data-title="{{ $video['title'] }}" @if ($video['coverUrl'] !== null) data-poster="{{ $video['coverUrl'] }}" @endif class="video-cover group/cover block aspect-video min-w-0" aria-label="{{ __('video_page.play', ['title' => $video['title']]) }}" x-on:click.prevent="play($el)" data-video-play data-video-id="{{ $video['id'] }}" @if ($video['embed'] !== null) rel="noopener" target="_blank" @endif>
                        @if ($video['cover'] !== null)
                            <x-store.responsive-image :image="$video['cover']" :alt="''" sizes="(min-width: 1024px) 66vw, 100vw" :loading="$loop->first ? 'eager' : 'lazy'" class="absolute inset-0 size-full object-cover" />
                        @elseif ($video['coverUrl'] !== null)
                            <img src="{{ $video['coverUrl'] }}" alt="" width="1280" height="720" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async" class="absolute inset-0 size-full object-cover">
                        @endif
                        <span class="video-play absolute left-1/2 top-1/2 flex size-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center bg-surface text-text-strong group-hover/cover:bg-surface-inverse group-hover/cover:text-text-inverse group-focus-visible/cover:bg-surface-inverse group-focus-visible/cover:text-text-inverse md:size-20" aria-hidden="true"><x-store.icon name="play" class="size-7 md:size-8" /></span>
                        @if ($video['time'] !== null)
                            <span class="type-caption absolute bottom-0 left-0 bg-surface-inverse px-3 py-1 tabular-nums text-text-inverse"><span class="sr-only">{{ __('video_page.duration', ['time' => $video['time']]) }}</span><span aria-hidden="true">{{ $video['time'] }}</span></span>
                        @endif
                    </a>
                </div>
                <div class="flex min-w-0 flex-col gap-stack">
                    @if ($video['featured'])
                        <p class="type-eyebrow text-text-muted">{{ __('video_page.featured') }}</p>
                    @endif
                    <h2 class="type-section-title break-words">{{ $video['title'] }}</h2>
                    @if ($video['description'] !== null)
                        <p class="type-body break-words">{{ $video['description'] }}</p>
                    @endif
                    @if ($video['transcript'] !== null)
                        <details class="border border-border" data-video-transcript>
                            <summary class="tap type-label disclosure-summary flex cursor-pointer items-center justify-between gap-action px-card py-title-desc text-text-strong focus-visible:focus-ring-inset"><span class="min-w-0 break-words">{{ __('media.transcript') }}</span></summary>
                            <div class="type-body break-words border-t border-border p-card">
                                @foreach (preg_split('/\R{2,}/', $video['transcript']) ?: [] as $paragraph)
                                    <p class="mb-2 last:mb-0">{{ $paragraph }}</p>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
            </article>
        @endforeach

        @if ($count > 1)
            <div class="flex min-w-0 flex-col gap-stack border-t border-border pt-group" data-video-list>
                <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-group gap-y-1">
                    <h2 class="type-card-title">{{ __('video_page.list_title') }}</h2>
                    <p class="type-caption tabular-nums">{{ trans_choice('video_page.count', $count, ['count' => $count]) }}</p>
                </div>
                <ul role="list" class="grid min-w-0 grid-cols-1 gap-grid-gap sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($videos as $video)
                        <li class="min-w-0">
                            <a href="{{ $video['watch'] }}" class="video-card group/card flex h-full min-w-0 flex-col border border-border bg-surface" @if ($loop->first) aria-current="true" @endif x-on:click.prevent="choose({{ $loop->index }})" data-video-card data-video-id="{{ $video['id'] }}" @if ($video['embed'] !== null) rel="noopener" target="_blank" @endif>
                                <span class="relative block aspect-video min-w-0 bg-surface-sunken">
                                    @if ($video['cover'] !== null)
                                        <x-store.responsive-image :image="$video['cover']" :alt="''" sizes="(min-width: 1280px) 22vw, (min-width: 1024px) 30vw, (min-width: 640px) 45vw, 100vw" loading="lazy" class="absolute inset-0 size-full object-cover" />
                                    @endif
                                    @if ($video['cover'] === null && $video['coverUrl'] !== null)
                                        <img src="{{ $video['coverUrl'] }}" alt="" width="640" height="360" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                                    @endif
                                    <span class="video-card-play absolute left-1/2 top-1/2 flex size-10 -translate-x-1/2 -translate-y-1/2 items-center justify-center bg-surface text-text-strong" aria-hidden="true"><x-store.icon name="play" size="sm" /></span>
                                    @if ($video['time'] !== null)
                                        <span class="type-caption absolute bottom-0 left-0 bg-surface-inverse px-2 py-0.5 tabular-nums text-text-inverse" aria-hidden="true">{{ $video['time'] }}</span>
                                    @endif
                                    <span class="video-card-state type-caption absolute right-0 top-0 hidden bg-action-primary px-2 py-0.5 text-text-inverse" data-video-state>{{ __('video_page.now_playing') }}</span>
                                </span>
                                <span class="type-card-title line-clamp-2 break-words p-card-compact">{{ $video['title'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
