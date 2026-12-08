@if (isset($block['tabs']))
    {{-- The newest products in tabs, one tab for each category card; the first category is open (spec 091). Without a script every panel stands under its own heading. --}}
    @php($tabs = collect($block['tabs'])->pluck('label', 'id')->all())
    <section class="section-space-top group/tabs min-w-0" x-data="storeTabs(@js(array_key_first($tabs)), @js(array_keys($tabs)))" aria-labelledby="home-new-title">
        <x-store.title-block :title="$block['title'] ?? __('store.home.new_title')" id="home-new-title" :eyebrow="trim($number.' / '.__('store.home.new_eyebrow'), ' /')" :description="__('store.home.new_description')" class="pb-group lg:flex-nowrap">
            <x-slot:actions>
                <div role="tablist" aria-label="{{ __('store.home.categories') }}" x-cloak class="flex min-w-0 max-w-full gap-6 overflow-x-auto border-b border-(color:--tab-border)" x-on:keydown.right.prevent="step(1)" x-on:keydown.left.prevent="step(-1)" x-on:keydown.home.prevent="go(0)" x-on:keydown.end.prevent="go(ids.length - 1)">
                    @foreach ($tabs as $id => $label)
                        <button type="button" role="tab" id="tab-{{ $id }}" x-ref="{{ $id }}" aria-controls="panel-{{ $id }}" x-bind:aria-selected="active === @js($id)" x-bind:tabindex="active === @js($id) ? 0 : -1" x-bind:class="active === @js($id) ? 'tab-underline text-(color:--tab-fg-selected)' : 'text-(color:--tab-fg) hover:text-(color:--tab-fg-hover)'" x-on:click="active = @js($id)" class="tap type-label min-w-11 shrink-0 px-1 focus-visible:focus-ring-inset active:bg-(color:--tab-bg-active)">{{ $label }}</button>
                    @endforeach
                </div>
            </x-slot:actions>
        </x-store.title-block>
        @foreach ($block['tabs'] as $tab)
            <x-store.tab-panel :id="$tab['id']" :title="$tab['label']">
                @if ($tab['cards'] === [])
                    <p class="type-body text-text-muted">{{ __('store.home.new_tab_empty') }}</p>
                @else
                    <x-store.grid>
                        @foreach ($tab['cards'] as $card)
                            <li><x-store.product-card :card="$card" :from-price="true" :compare="true" /></li>
                        @endforeach
                    </x-store.grid>
                @endif
            </x-store.tab-panel>
        @endforeach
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
