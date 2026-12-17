@props(['block'])

{{-- The home page fabric finder (spec 094): the index of needs and the stage of answers. It opens in a dialog from the home page's choice card, which names the picked need through the finder-pick window event. Alpine marks the group ready, shows the index and hides the answers that are not picked (AC-BR-07). The index and the stage open on caption rows of one height, and from lg the stage takes the height of the index and the sample link (design.md "Dördüncü tur"). A block is FabricFinderPicks' FinderResult. --}}
<div class="group/tabs flex min-w-0 flex-col gap-(--spacing-grid-gap) lg:grid lg:grid-cols-12" x-data="storeTabs(@js($block['initial']), @js(array_column($block['needs'], 'id')))" x-on:finder-pick.window="active = $event.detail">
    <div class="flex min-w-0 flex-col lg:col-span-5 lg:row-start-1">
        <p id="home-finder-choose" class="type-eyebrow flex min-h-9 items-center pb-stack text-text-muted">{{ __('store.home.finder_choose') }}</p>
        <x-store.need-picker :needs="$block['needs']" labelledby="home-finder-choose" class="lg:flex-1" />
    </div>
    <div class="flex min-w-0 flex-col gap-10 group-data-[tabs-ready]/tabs:gap-0 lg:col-span-7 lg:col-start-6 lg:row-span-2 lg:row-start-1" aria-live="polite">
        @foreach ($block['needs'] as $need)
            @php($pair = count($need['picks']) > 1)
            <section role="tabpanel" id="panel-{{ $need['id'] }}" aria-labelledby="tab-{{ $need['id'] }}" tabindex="0" x-bind:hidden="active !== @js($need['id'])" class="finder-stage flex min-w-0 flex-col lg:h-full">
                <h3 class="type-card-title flex min-h-9 items-center gap-2 pb-stack break-words"><span aria-hidden="true" class="type-data leading-none tabular-nums text-text-muted">{{ sprintf('%02d', $loop->iteration) }}</span> {{ $need['title'] }}</h3>
                <ul @class(['grid flex-1 grid-cols-1 gap-(--spacing-grid-gap)', 'lg:grid-cols-5' => $pair]) aria-label="{{ __('store.home.finder_results') }}">
                    @foreach ($need['picks'] as $index => $pick)
                        <li @class(['min-w-0', 'lg:col-span-3' => $pair && $index === 0, 'lg:col-span-2' => $pair && $index > 0])>
                            <x-store.link :href="$pick['path']" :prefetch="$pick['url'] === $pick['path']" :data-filtered-href="$pick['url'] === $pick['path'] ? null : $pick['url']" data-finder-pick="{{ $loop->parent->iteration }}-{{ $loop->iteration }}" :aria-label="__('store.home.finder_view', ['name' => $pick['name']])" class="{{ \Illuminate\Support\Arr::toCssClasses(['tap group relative isolate flex h-full min-w-0 flex-col justify-end overflow-hidden bg-surface-inverse lg:min-h-96', 'min-h-112' => $index === 0, 'min-h-80' => $index > 0]) }}">
                                @if ($pick['picture'] !== null)
                                    <x-store.responsive-image :image="$pick['picture']" :alt="$pick['picture']->alt" aria-hidden="true" sizes="(min-width: 1024px) 40vw, 100vw" loading="lazy" class="absolute inset-0 size-full object-cover motion-safe:transition-transform motion-safe:duration-700 motion-safe:group-hover:scale-105" />
                                @else
                                    <span aria-hidden="true" class="absolute inset-0 grid place-items-center text-text-inverse/15"><x-store.icon :name="$need['icon']" size="xl" class="size-24" /></span>
                                @endif
                                <span aria-hidden="true" class="pointer-events-none absolute inset-x-0 bottom-0 h-3/4 bg-linear-to-t from-surface-inverse/92 via-surface-inverse/60 to-transparent"></span>
                                <span class="absolute inset-s-0 top-0 flex flex-wrap items-center gap-2 p-card">
                                    <span class="type-eyebrow flex items-center gap-2 bg-surface-inverse px-2 py-1 text-text-inverse">
                                        @if ($index === 0)
                                            <span aria-hidden="true" class="size-2 bg-action-primary"></span>
                                        @endif
                                        {{ $index === 0 ? __('store.home.finder_recommended') : __('store.home.finder_alternative') }}
                                    </span>
                                    @if ($pick['light_label'] !== null)
                                        <span class="type-eyebrow border border-text-inverse/60 bg-surface-inverse/60 px-2 py-1 text-text-inverse">{{ $pick['light_label'] }}</span>
                                    @endif
                                </span>
                                <span class="relative flex min-w-0 flex-col gap-title-desc p-card">
                                    <span @class(['break-words text-text-inverse', 'type-display' => $index === 0, 'type-section-title' => $index > 0])>{{ $pick['name'] }}</span>
                                    <span @class(['type-body max-w-prose text-text-inverse/85', 'line-clamp-4' => $index > 0])>{{ $pick['reason'] }}</span>
                                    @if ($pick['facts'] !== [])
                                        <span class="flex flex-wrap gap-2">
                                            @foreach ($pick['facts'] as $fact)
                                                <span class="type-caption border border-text-inverse/40 px-2 py-1 text-text-inverse">{{ $fact['label'] }}: {{ $fact['value'] }}</span>
                                            @endforeach
                                        </span>
                                    @endif
                                    <span class="{{ \Illuminate\Support\Arr::toCssClasses(['type-label mt-title-desc flex min-h-11 items-center justify-between gap-action border px-card motion-safe:transition-colors motion-safe:duration-(--duration-base)', 'border-(color:--button-primary-border) bg-(color:--button-primary-bg) text-(color:--button-primary-fg) group-hover:bg-(color:--button-primary-bg-hover)' => $index === 0, 'border-text-inverse/60 text-text-inverse group-hover:bg-text-inverse/15' => $index > 0]) }}">
                                        {{ __('store.home.finder_cta') }}
                                        <x-store.icon name="arrow-right" size="sm" class="motion-safe:transition-transform motion-safe:duration-(--duration-base) motion-safe:group-hover:translate-x-1" />
                                    </span>
                                </span>
                                <x-store.corner-marks class="[&_.corner-mark]:m-1.5 [&_.corner-mark]:border-text-inverse opacity-60 motion-safe:transition-opacity motion-safe:duration-300 group-hover:opacity-100 group-focus-visible:opacity-100" />
                            </x-store.link>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
    @if ($block['sample_url'] !== null)
        <x-store.button :href="$block['sample_url']" variant="secondary" size="lg" class="w-full justify-between lg:col-span-5 lg:row-start-2">{{ __('store.home.finder_sample') }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
    @endif
</div>
