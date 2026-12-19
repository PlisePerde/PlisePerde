@php
    // The price calculator page above its guide (spec 104 design.md, ADR-0841): the workbench, then the formula worked through one
    // example window, then the example table. Every figure comes from WindowQuote, the cart's own pricing path.
    $examples = $info['examples'] ?? null;
    $worked = $examples['worked']['window'] ?? null;
    $facts = app(\App\Services\Content\LiveFacts::class);
    $locale = app()->getLocale();
@endphp

<section id="price-calculator" class="container-page section-space-bottom" aria-labelledby="calc-heading" data-info-calculator>
    <div class="flex min-w-0 flex-col gap-group">
        <x-store.title-block :title="__('store.calculator_page.workbench_title')" :description="__('store.calculator_page.workbench_intro')" :level="2" id="calc-heading" />
        <livewire:store.price-calculator />
    </div>
</section>

@if ($worked !== null)
    <section class="calc-formula-band section-space-bottom" aria-labelledby="calc-formula-heading" data-calculator-formula>
        <div class="container-page flex min-w-0 flex-col gap-group">
            <x-store.title-block :title="__('store.calculator_page.formula_title')" :description="__('store.calculator_page.formula_intro', ['model' => $examples['model'], 'size' => $worked['entered']])" :level="2" id="calc-formula-heading" />
            <ol class="calc-formula">
                <li class="calc-formula-step">
                    <span class="calc-formula-label">{{ __('store.calculator_page.formula_size') }}</span>
                    <strong class="calc-formula-value">{{ $worked['entered'] }}</strong>
                    <span class="calc-formula-note">{{ __('store.calculator_page.formula_size_note') }}</span>
                </li>
                <li class="calc-formula-step">
                    <span class="calc-formula-op" aria-hidden="true">→</span>
                    <span class="calc-formula-label">{{ __('store.calculator_page.formula_billed') }}</span>
                    <strong class="calc-formula-value">{{ $worked['billed'] }}</strong>
                    <span class="calc-formula-note">{{ __('store.calculator_page.formula_billed_note', ['step' => $facts->fill('{size_step}', $locale)]) }}</span>
                </li>
                <li class="calc-formula-step">
                    <span class="calc-formula-op" aria-hidden="true">=</span>
                    <span class="calc-formula-label">{{ __('store.calculator_page.formula_area') }}</span>
                    <strong class="calc-formula-value">{{ $worked['area'] }}</strong>
                    <span class="calc-formula-note">{{ __('store.calculator_page.formula_area_note', ['area' => $facts->fill('{flat_area}', $locale)]) }}</span>
                </li>
                <li class="calc-formula-step">
                    <span class="calc-formula-op" aria-hidden="true">×</span>
                    <span class="calc-formula-label">{{ __('store.calculator_page.formula_rate') }}</span>
                    <strong class="calc-formula-value">{{ $worked['squareMetre'] }}</strong>
                    <span class="calc-formula-note">{{ __('store.calculator_page.formula_rate_note') }}</span>
                </li>
                <li class="calc-formula-step">
                    <span class="calc-formula-op" aria-hidden="true">=</span>
                    <span class="calc-formula-label">{{ __('store.prices_page.net') }}</span>
                    <strong class="calc-formula-value">{{ $worked['net'] }}</strong>
                    <span class="calc-formula-note">{{ __('store.calculator_page.formula_net_note') }}</span>
                </li>
                <li class="calc-formula-step calc-formula-result">
                    <span class="calc-formula-op" aria-hidden="true">+</span>
                    <span class="calc-formula-label">{{ __('store.calculator_page.formula_gross') }}</span>
                    <strong class="calc-formula-value">{{ $worked['gross'] }}</strong>
                    <span class="calc-formula-note">{{ $worked['tax'] !== null ? __('store.calculator_page.formula_gross_note', ['tax' => $worked['tax']]) : '' }}</span>
                </li>
            </ol>
        </div>
    </section>

    <section class="container-page section-space-bottom" aria-labelledby="calc-examples-heading" data-calculator-examples>
        <div class="flex min-w-0 flex-col gap-group">
            <x-store.title-block :title="__('store.calculator_page.examples_title', ['year' => $facts->fill('{year}', $locale)])" :description="__('store.calculator_page.examples_intro', ['model' => $examples['model']])" :level="2" id="calc-examples-heading" />
            <div class="relative min-w-0 overflow-x-auto bg-surface" tabindex="0" role="group" aria-label="{{ __('store.calculator_page.examples_caption', ['model' => $examples['model']]) }}">
                <table class="data-table calc-examples">
                    <caption class="sr-only">{{ __('store.calculator_page.examples_caption', ['model' => $examples['model']]) }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('store.calculator_page.formula_size') }}</th>
                            <th scope="col">{{ __('store.calculator_page.formula_billed') }}</th>
                            <th scope="col">{{ __('store.calculator_page.formula_area') }}</th>
                            <th scope="col">{{ __('store.calculator_page.examples_sum') }}</th>
                            <th scope="col" class="text-end">{{ __('store.calculator_page.formula_gross') }}</th>
                            <th scope="col"><span class="sr-only">{{ __('store.calculator_page.examples_action') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($examples['rows'] as $index => $row)
                            <tr>
                                <th scope="row" class="whitespace-nowrap">{{ $row['window']['entered'] }}</th>
                                <td @class(['whitespace-nowrap', 'calc-examples-rounded' => $row['window']['rounded']])>{{ $row['window']['billed'] }}</td>
                                <td class="whitespace-nowrap tabular-nums">{{ $row['window']['area'] }}</td>
                                <td>{{ $row['window']['baseRule'] }} = {{ $row['window']['base'] }}</td>
                                <td class="text-end whitespace-nowrap tabular-nums font-semibold">{{ $row['window']['gross'] }}</td>
                                <td class="text-end"><a href="#price-calculator" class="calc-examples-try" x-data x-on:click="$dispatch('price-calculator-example', { index: {{ $index }} })" data-calculator-example="{{ $index }}">{{ __('store.calculator_page.examples_try') }}</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="type-caption">{{ __('store.calculator_page.examples_note') }}</p>
        </div>
    </section>
@endif
