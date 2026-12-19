@if (isset($block['tabs']))
    {{-- The newest products in tabs on a tape measure, one tab for each category card; the chosen tab is measured by a green dimension line (resources/css/store/tape.css). Every panel is in the page: the closed ones are hidden "until found", so find-in-page and a link to a panel still open them. --}}
    @php
        $rule = 'bg-text-strong/50';
        $ids = array_column($block['tabs'], 'id');
    @endphp
    <section class="full-bleed mt-section min-w-0 border-y border-border bg-surface-muted py-section" x-data="storeTabs(@js($ids[0]), @js($ids))" aria-labelledby="home-new-title" data-home-prices>
        <div class="container-page min-w-0">
            <div class="flex min-w-0 flex-col gap-title-desc pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
                <div class="flex min-w-0 items-center gap-3">
                    <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                    <h2 id="home-new-title" class="type-display min-w-0 text-balance break-words">{{ $block['title'] ?? __('store.home.new_title') }}</h2>
                </div>
                <div class="flex min-w-0 items-stretch gap-3 lg:max-w-xl lg:shrink-0">
                    <p class="type-description min-w-0 max-w-prose text-text-muted lg:text-end">{{ $block['intro'] ?? __('store.home.new_description') }}</p>
                    <span aria-hidden="true" class="hidden w-8 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                </div>
            </div>

            <div role="tablist" aria-labelledby="home-new-title" class="min-w-0 touch-pan-x overflow-x-auto overflow-y-hidden overscroll-x-contain select-none pb-px [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                x-data="{ down: false, moved: false, x: 0, left: 0 }"
                x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)" x-on:keydown.home.prevent="go(0)" x-on:keydown.end.prevent="go(ids.length - 1)"
                x-on:pointerdown="if ($event.pointerType === 'mouse' && $el.scrollWidth > $el.clientWidth) { down = true; moved = false; x = $event.clientX; left = $el.scrollLeft }"
                x-on:pointermove.window="if (down) { const d = $event.clientX - x; if (Math.abs(d) > 4) { moved = true; $el.scrollLeft = left - d } }"
                x-on:pointerup.window="down = false"
                x-on:click.capture="if (moved) { $event.preventDefault(); $event.stopPropagation(); moved = false }"
                x-bind:class="$el.scrollWidth > $el.clientWidth && 'cursor-grab active:cursor-grabbing'">
                <div class="tape-tabs" role="none">
                    @foreach ($block['tabs'] as $tab)
                        <button type="button" role="tab" id="tab-{{ $tab['id'] }}" x-ref="{{ $tab['id'] }}" aria-controls="panel-{{ $tab['id'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}"
                            x-bind:aria-selected="active === @js($tab['id'])" x-bind:tabindex="active === @js($tab['id']) ? 0 : -1"
                            x-on:click="active = @js($tab['id'])" x-on:focus="$el.scrollIntoView({ block: 'nearest', inline: 'center' })"
                            class="tap tape-tab group/t relative flex flex-col items-stretch gap-2 text-start focus-visible:focus-ring-inset" data-prices-tab="{{ $tab['id'] }}">
                            <span class="type-label ps-2 text-text-muted transition-colors duration-200 group-hover/t:text-text-strong group-aria-selected/t:text-text-strong">{{ $tab['label'] }}</span>
                            <span aria-hidden="true" class="tape-ruler"></span>
                            <span aria-hidden="true" @class(['absolute start-0 -bottom-px z-10 flex h-[calc(1rem+1px)] origin-left scale-x-0 items-end border-x border-action-primary motion-safe:transition-transform motion-safe:duration-200 group-aria-selected/t:scale-x-100', '-end-px' => ! $loop->last, 'end-0' => $loop->last])>
                                <span class="block h-0.5 w-full bg-action-primary"></span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            @foreach ($block['tabs'] as $tab)
                {{-- A closed panel is hidden "until found" and still has a box, so the panel itself carries no space; its inside does. --}}
                <div role="tabpanel" id="panel-{{ $tab['id'] }}" aria-labelledby="tab-{{ $tab['id'] }}" tabindex="0" @unless ($loop->first) hidden="until-found" @endunless
                    x-effect="active === @js($tab['id']) ? $el.removeAttribute('hidden') : $el.setAttribute('hidden', 'until-found')" x-on:beforematch="active = @js($tab['id'])" data-prices-panel="{{ $tab['id'] }}">
                    <div class="pt-group">
                        <h3 class="sr-only">{{ $tab['name'] }}</h3>
                        @if ($tab['cards'] === [])
                            <p class="type-body text-text-muted">{{ __('store.home.new_tab_empty') }}</p>
                        @else
                            <x-store.grid>
                                @foreach ($tab['cards'] as $card)
                                    <li><x-store.product-card :card="$card" :from-price="true" :compare="true" /></li>
                                @endforeach
                            </x-store.grid>
                        @endif
                        {{-- One dimension line under the panel with a label at each end: the left end leads to this category's part of the guide page (Plise Perde Modelleri), the right end to the whole category. Each half turns green under its own pointer; on a phone the two stack and both read tick, label, line. --}}
                        <div class="mt-group flex min-w-0 flex-col sm:flex-row sm:items-center">
                            @if ($block['guide_title'] !== null && $tab['guide_url'] !== null)
                                <x-store.link :href="$tab['guide_url']" class="group/guide flex min-h-11 min-w-0 flex-1 items-center gap-3 text-text-strong" data-home-cta="prices-guide" data-category="{{ $tab['id'] }}">
                                    <span aria-hidden="true" class="h-3 w-px shrink-0 {{ $rule }} transition-colors duration-200 group-hover/guide:bg-action-primary group-focus-visible/guide:bg-action-primary"></span>
                                    <span class="type-label min-w-0 text-balance">{{ $block['guide_title'] }}<span class="sr-only">: {{ $tab['name'] }}</span></span>
                                    <x-store.icon name="arrow-right" size="sm" class="text-action-primary motion-safe:transition-transform motion-safe:duration-150 motion-safe:group-hover/guide:translate-x-0.5" />
                                    <span aria-hidden="true" class="h-px min-w-8 flex-1 {{ $rule }} transition-colors duration-200 group-hover/guide:bg-action-primary group-focus-visible/guide:bg-action-primary"></span>
                                </x-store.link>
                            @endif
                            <x-store.link :href="$tab['url']" class="group/all flex min-h-11 min-w-0 flex-1 items-center gap-3 text-text-strong" data-home-cta="prices-all" data-category="{{ $tab['id'] }}">
                                <span aria-hidden="true" class="order-last h-px min-w-8 flex-1 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary sm:order-none"></span>
                                <span class="type-label min-w-0 text-balance sm:text-end">{{ __('store.home.prices_all') }}<span class="sr-only">: {{ $tab['name'] }}</span></span>
                                <x-store.icon name="arrow-right" size="sm" class="text-action-primary motion-safe:transition-transform motion-safe:duration-150 motion-safe:group-hover/all:translate-x-0.5" />
                                <span aria-hidden="true" class="order-first h-3 w-px shrink-0 {{ $rule }} transition-colors duration-200 group-hover/all:bg-action-primary group-focus-visible/all:bg-action-primary sm:order-none"></span>
                            </x-store.link>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@else
    <section class="section-space-top min-w-0">
        <x-store.section-heading :title="$block['title'] ?? __('store.home.new_title')" :number="$number" :eyebrow="__('store.home.new_eyebrow')" />
        <x-store.grid>
            @foreach ($block['cards'] as $card)
                <li><x-store.product-card :card="$card" :from-price="true" :compare="true" /></li>
            @endforeach
        </x-store.grid>
    </section>
@endif
