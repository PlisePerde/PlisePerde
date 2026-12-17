@php
    $number = static fn (int $position): string => str_pad((string) $position, 2, '0', STR_PAD_LEFT);
    $total = array_sum(array_column($groups, 'count'));
    // A group of brands with a country draws wide tiles with a caption; a plain one a dense wall of logos (spec 098 §3).
    $columns = ['detailed' => ['base' => 2, 'md' => 5, 'lg' => 5], 'plain' => ['base' => 3, 'md' => 5, 'lg' => 7]];
    $grids = ['detailed' => 'grid-cols-2 md:grid-cols-5', 'plain' => 'grid-cols-3 md:grid-cols-5 lg:grid-cols-7'];
    $spans = [
        'base' => [1 => 'col-span-1', 2 => 'col-span-2', 3 => 'col-span-3'],
        'md' => [1 => 'md:col-span-1', 2 => 'md:col-span-2', 3 => 'md:col-span-3', 4 => 'md:col-span-4', 5 => 'md:col-span-5'],
        'lg' => [1 => 'lg:col-span-1', 2 => 'lg:col-span-2', 3 => 'lg:col-span-3', 4 => 'lg:col-span-4', 5 => 'lg:col-span-5', 6 => 'lg:col-span-6', 7 => 'lg:col-span-7'],
    ];
    $shown = ['base' => ['hidden', 'flex'], 'md' => ['md:hidden', 'md:flex'], 'lg' => ['lg:hidden', 'lg:flex']];
    $indexColumns = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'];
@endphp

{{-- The index and the count of the walls: each group is an anchor with its number, size and name; the last cell adds them up. --}}
@if (count($groups) > 1)
    <nav class="container-page section-space-bottom" aria-label="{{ __('store.corporate.references.index') }}" data-reference-index>
        <ul role="list" class="grid gap-px border border-border bg-border {{ $indexColumns[count($groups) + 1] ?? $indexColumns[4] }}">
            @foreach ($groups as $group)
                <li class="flex min-w-0">
                    {{-- A phone reads the index as one row per group (number, name, size, arrow); from sm up each group is a tall cell with its size large. --}}
                    <a href="#reference-{{ $group['key'] }}" class="group/jump tap grid min-h-14 w-full min-w-0 grid-cols-[auto_minmax(0,1fr)_auto_auto] items-center gap-x-3 bg-surface px-card py-3 transition-colors duration-(--duration-base) [grid-template-areas:'num_name_count_arrow'] hover:bg-surface-muted focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus sm:min-h-32 sm:grid-cols-[minmax(0,1fr)_auto] sm:grid-rows-[auto_1fr_auto_auto] sm:items-start sm:p-card sm:[grid-template-areas:'num_arrow'_'._.'_'count_count'_'name_name']" data-reference-jump="{{ $group['key'] }}">
                        <span aria-hidden="true" class="type-data tabular-nums text-text-muted transition-colors duration-(--duration-base) [grid-area:num] group-hover/jump:text-action-primary">{{ $number($loop->iteration) }}</span>
                        <x-store.icon name="arrow-down" size="sm" class="text-text-muted transition-transform duration-(--duration-base) [grid-area:arrow] group-hover/jump:translate-y-0.5 motion-reduce:transition-none sm:justify-self-end" />
                        <span class="type-card-title tabular-nums [grid-area:count] sm:type-display sm:pt-stack">{{ \Illuminate\Support\Number::format($group['count'], locale: app()->getLocale()) }}</span>
                        <span class="type-card-title min-w-0 break-words [grid-area:name]">{{ $group['name'] }}</span>
                    </a>
                </li>
            @endforeach
            <li class="grid min-h-14 min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 bg-surface-inverse px-card py-3 [grid-template-areas:'name_count'] sm:min-h-32 sm:grid-rows-[auto_1fr_auto_auto] sm:items-start sm:p-card sm:[grid-template-areas:'num'_'.'_'count'_'name'] sm:grid-cols-1" data-reference-total>
                <span aria-hidden="true" class="type-data hidden [grid-area:num] sm:block">&nbsp;</span>
                <span class="type-card-title me-7 tabular-nums text-text-inverse [grid-area:count] sm:type-display sm:me-0 sm:pt-stack sm:text-text-inverse">{{ \Illuminate\Support\Number::format($total, locale: app()->getLocale()) }}</span>
                <span class="type-card-title min-w-0 break-words text-text-inverse [grid-area:name]">{{ __('store.corporate.references.total') }}</span>
            </li>
        </ul>
    </nav>
@endif

@foreach ($groups as $group)
    @php
        $look = $group['detailed'] ? 'detailed' : 'plain';
        $last = $loop->last;
        $rest = array_map(static fn (int $cols): int => \App\Services\Content\ReferenceGroups::rest($group['count'], $cols), $columns[$look]);
    @endphp
    <section id="reference-{{ $group['key'] }}" class="container-page section-space-bottom min-w-0 scroll-mt-(--spacing-section)" aria-labelledby="reference-{{ $group['key'] }}-title" data-reference-group="{{ $group['key'] }}">
        <div class="flex min-w-0 flex-col gap-group">
            <div class="flex min-w-0 flex-wrap items-end justify-between gap-x-group gap-y-2 border-b border-border-subtle pb-stack">
                <div class="flex min-w-0 items-baseline gap-3">
                    <span aria-hidden="true" class="type-data tabular-nums text-action-primary">{{ $number($loop->iteration) }}</span>
                    <h2 id="reference-{{ $group['key'] }}-title" class="type-section-title min-w-0 break-words">{{ $group['name'] }}</h2>
                </div>
                <p class="type-caption tabular-nums text-text-muted">{{ trans_choice('store.corporate.references.count', $group['count'], ['count' => $group['count']]) }}</p>
            </div>
            <ul role="list" class="grid gap-px border border-border bg-border {{ $grids[$look] }}" data-reference-wall="{{ $look }}">
                @foreach ($group['logos'] as $logo)
                    {{-- A figure ties the brand and its country to the logo for an image search; a plain wall names the brand in the alt text only. --}}
                    <li class="logo-tile flex min-w-0 bg-surface" data-reference-logo>
                        <figure class="m-0 flex min-w-0 flex-1 flex-col">
                            <span class="flex aspect-[2/1] min-w-0 items-center justify-center p-2">
                                <x-store.responsive-image :image="$logo['image']" :alt="$logo['name']" sizes="(min-width: 1024px) 260px, (min-width: 768px) 30vw, 45vw" loading="lazy" class="size-full object-contain" />
                            </span>
                            @if ($group['detailed'])
                                <figcaption class="flex min-w-0 flex-col gap-0.5 border-t border-border px-card py-2 lg:flex-row lg:items-baseline lg:justify-between lg:gap-2">
                                    <span class="type-label min-w-0 break-words">{{ $logo['name'] }}</span>
                                    @if ($logo['note'] !== null)
                                        <span class="type-caption shrink-0 text-text-muted">{{ $logo['note'] }}</span>
                                    @endif
                                </figcaption>
                            @endif
                        </figure>
                    </li>
                @endforeach
                @if ($last)
                    {{-- The call closes the last row of the last wall: one cell or more, never a hole (DS-45t). --}}
                    <li class="{{ \Illuminate\Support\Arr::toCssClasses(['flex min-w-0', $spans['base'][$rest['base'] ?: $columns[$look]['base']] ?? '', $spans['md'][$rest['md'] ?: $columns[$look]['md']] ?? '', $spans['lg'][$rest['lg'] ?: $columns[$look]['lg']] ?? '']) }}">
                        <x-store.link :href="app(\App\Services\Routing\StorePages::class)->url('contact')" class="tap group flex min-h-24 w-full min-w-0 items-center justify-between gap-stack bg-surface-inverse p-card text-text-inverse transition-colors duration-(--duration-base) hover:bg-surface-inverse-sunken focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus" data-reference-cta>
                            <span class="flex min-w-0 flex-col gap-title-desc-tight">
                                <span class="type-card-title break-words text-text-inverse">{{ __('store.corporate.references.cta_title') }}</span>
                                <span class="type-caption text-text-inverse/80 break-words">{{ __('store.corporate.references.cta_text') }}</span>
                            </span>
                            <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center border border-text-inverse/40 transition-colors duration-(--duration-base) group-hover:border-text-inverse group-hover:bg-text-inverse group-hover:text-surface-inverse">
                                <x-store.icon name="arrow-right" size="sm" />
                            </span>
                        </x-store.link>
                    </li>
                @else
                    <li aria-hidden="true" class="{{ \Illuminate\Support\Arr::toCssClasses(['bg-surface', $rest['base'] === 0 ? $shown['base'][0] : $shown['base'][1].' '.$spans['base'][$rest['base']], $rest['md'] === 0 ? $shown['md'][0] : $shown['md'][1].' '.$spans['md'][$rest['md']], $rest['lg'] === 0 ? $shown['lg'][0] : $shown['lg'][1].' '.$spans['lg'][$rest['lg']]]) }}"></li>
                @endif
            </ul>
        </div>
    </section>
@endforeach

@include('store.partials.corporate.text-parts', ['label' => $title])
