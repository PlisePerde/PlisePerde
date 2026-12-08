@props(['products', 'rows', 'removable' => false])

@php
    // Every product is a column of the shared data table; a row is "same" when all its cells read alike, so the toggles can mark or hide it.
    $columns = ['feature' => __('commerce.compare.feature')];
    $lines = [];

    if (count($products) >= 2) {
        foreach (array_values($products) as $index => $product) {
            $columns['product'.$index] = new \Illuminate\Support\HtmlString(view('store.compare.heading', ['product' => $product, 'removable' => $removable])->render());
        }

        foreach ($rows as $row) {
            $same = count(array_unique(array_map(static fn (mixed $cell): string => (string) $cell, $row['values']))) === 1;
            $line = ['feature' => $row['label'], '_attributes' => ['data-compare-row' => $same ? 'same' : 'differs'] + ($same ? ['x-bind:hidden' => 'onlyDifferences'] : [])];

            foreach (array_values($row['values']) as $index => $value) {
                $line['product'.$index] = $same ? $value : new \Illuminate\Support\HtmlString(e($value).' <span class="sr-only">('.e(__('commerce.compare.differs')).')</span>');
            }

            $lines[] = $line;
        }

        // Without a row to compare the header still names the products.
        $lines = $lines === [] ? [['feature' => '']] : $lines;
    }
@endphp

{{-- Products side by side: the first column (the feature names) stays put while the table scrolls sideways; two switches mark or hide what is the same. --}}
@if (count($products) >= 2)
    <div {{ $attributes->class('flex min-w-0 flex-col gap-action') }} x-data="storeCompareTable" x-bind:data-highlight="highlight" data-compare-table>
        <div class="flex flex-wrap gap-x-6" x-cloak>
            <x-store.checkbox name="compare-highlight" :label="__('commerce.compare.highlight')" x-model="highlight" />
            <x-store.checkbox name="compare-differences" :label="__('commerce.compare.only_differences')" x-model="onlyDifferences" />
        </div>
        <x-store.data-table :caption="__('commerce.compare.table_caption')" :columns="$columns" :rows="$lines" :sticky="true" :hide-caption="true" class="data-table-compare border border-border" />
    </div>
@else
    <p {{ $attributes->class('text-sm text-text-muted') }} data-compare-empty>{{ __('commerce.compare.empty') }}</p>
@endif
