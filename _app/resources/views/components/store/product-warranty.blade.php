@props(['rows' => [], 'id' => 'warranty'])

{{-- The warranty period of each component of the product, from the shop's warranty policies (LEG-02-0115). --}}
@if ($rows !== [])
    <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="{{ $id }}-heading" data-product-warranty>
        <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('product_page.warranty.title') }}</h2>
        <dl class="card-tile type-body grid grid-cols-2">
            @foreach ($rows as $row)
                <dt class="min-w-0 hyphens-auto break-words p-card-compact">{{ __('product_page.warranty.components.'.$row['component']->value) }}</dt>
                <dd class="min-w-0 break-words p-card-compact font-medium text-text-strong">{{ trans_choice('product_page.warranty.months', $row['months'], ['count' => $row['months']]) }}</dd>
            @endforeach
        </dl>
    </section>
@endif
