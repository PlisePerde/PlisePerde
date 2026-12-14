@php
    $locale = app()->getLocale();
    $history = app(\App\Services\Store\VersionHistory::class);
    $releases = $history->releases($locale);
    $changeCount = array_sum(array_map(static fn (array $release): int => count($release['changes']), $releases));
    $date = static fn (\Carbon\CarbonImmutable $moment): string => $history->moment($moment, $locale, 'LL');
    $time = static fn (\Carbon\CarbonImmutable $moment): string => $history->moment($moment, $locale, 'LT');
    $badges = ['new' => 'new', 'improvement' => 'made-to-measure', 'fix' => 'sold-out', 'content' => 'sold-out'];
@endphp

<x-store.layout :title="__('version_history.title')" store-page="version.history" robots="noindex, follow" page-type="content">
    <x-slot:header>
        <x-store.header />
    </x-slot:header>

    <x-store.page-header :title="__('version_history.title')" />

    <div class="container-page section-space flex min-w-0 flex-col gap-group" data-version-history>
        @if ($releases === [])
            <x-store.empty-state :title="__('version_history.empty_title')" />
        @else
            @php($newest = $releases[0])
            @php($oldest = $releases[count($releases) - 1])
            <dl class="grid min-w-0 grid-cols-2 gap-grid-gap md:grid-cols-4" data-version-summary>
                @foreach ([
                    ['label' => __('version_history.current'), 'value' => 'v'.$newest['version']],
                    ['label' => __('version_history.releases'), 'value' => (string) count($releases)],
                    ['label' => __('version_history.changes'), 'value' => (string) $changeCount],
                    ['label' => __('version_history.first_release'), 'value' => $date($oldest['released_at'])],
                ] as $fact)
                    <div class="flex min-w-0 flex-col gap-title-desc border border-border p-card">
                        <dt class="type-eyebrow">{{ $fact['label'] }}</dt>
                        <dd class="type-section-title tabular-nums break-words">{{ $fact['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="grid min-w-0 gap-group version-layout">
                <nav aria-labelledby="version-index-title" class="min-w-0 self-start lg:sticky lg:top-stack">
                    <h2 id="version-index-title" class="type-eyebrow">{{ __('version_history.index') }}</h2>
                    <ol role="list" class="mt-title-desc flex flex-wrap gap-x-4 lg:flex-col">
                        @foreach ($releases as $release)
                            <li><a href="#{{ $release['anchor'] }}" class="tap inline-flex min-w-11 items-center type-body tabular-nums">v{{ $release['version'] }}</a></li>
                        @endforeach
                    </ol>
                </nav>

                <ol role="list" class="flex min-w-0 flex-col gap-group">
                    @foreach ($releases as $release)
                        <li id="{{ $release['anchor'] }}" class="min-w-0 scroll-mt-(--spacing-section)">
                            <article aria-labelledby="{{ $release['anchor'] }}-title" class="flex min-w-0 flex-col gap-stack border border-border p-panel" data-release>
                                <header class="flex min-w-0 flex-col gap-title-desc">
                                    <div class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">
                                        <h2 id="{{ $release['anchor'] }}-title" class="type-section-title tabular-nums">{{ __('version_history.version', ['version' => $release['version']]) }}</h2>
                                        @if ($loop->first)
                                            <x-store.badge variant="new">{{ __('version_history.latest') }}</x-store.badge>
                                        @endif
                                        <p class="type-caption tabular-nums lg:ms-auto"><time datetime="{{ $release['released_at']->toIso8601String() }}">{{ $date($release['released_at']) }} · {{ $time($release['released_at']) }}</time></p>
                                    </div>
                                    <p class="type-card-title break-words">{{ $release['title'] }}</p>
                                    @if ($release['summary'] !== '')
                                        <p class="type-description max-w-(--container-prose) break-words">{{ $release['summary'] }}</p>
                                    @endif
                                </header>
                                @if ($release['changes'] !== [])
                                    <ul role="list" class="flex min-w-0 flex-col divide-y divide-border border-t border-border">
                                        @foreach ($release['changes'] as $change)
                                            <li class="flex min-w-0 flex-col items-start gap-2 py-title-desc sm:flex-row sm:gap-stack">
                                                <x-store.badge :variant="$badges[$change['type']] ?? 'sold-out'" class="shrink-0 sm:w-28 sm:justify-center">{{ __('version_history.types.'.$change['type']) }}</x-store.badge>
                                                <span class="type-body min-w-0 break-words">{{ $change['text'] }}@if ($change['link'] !== null) <x-store.link :href="$change['link']['url']" :mark="false" class="font-semibold underline underline-offset-4" data-version-link>{{ $change['link']['label'] }}</x-store.link>@endif</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </article>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </div>

    <x-slot:footer>
        <x-store.footer />
    </x-slot:footer>
</x-store.layout>
