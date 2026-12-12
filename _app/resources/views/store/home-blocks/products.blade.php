@if (isset($block['tabs']))
    {{-- The newest products in tabs, one tab for each category card; the first category is open (spec 091). Without a script every panel stands under its own heading. --}}
    @php($tabs = collect($block['tabs'])->pluck('label', 'id')->all())
    <section class="section-space-top group/tabs min-w-0" x-data="storeTabs(@js(array_key_first($tabs)), @js(array_keys($tabs)))" aria-labelledby="home-new-title">
        <x-store.title-block :title="$block['title'] ?? __('store.home.new_title')" id="home-new-title" :eyebrow="trim($number.' / '.__('store.home.new_eyebrow'), ' /')" :description="__('store.home.new_description')" class="pb-group lg:flex-nowrap">
            <x-slot:actions>
                <x-store.tabs :tabs="$tabs" :list-only="true" :aria-label="__('store.home.categories')" class="min-w-0 max-w-full" />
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
