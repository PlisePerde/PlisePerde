@props(['rows' => [], 'id' => 'warranty', 'bare' => false])

{{-- The warranty period of each component of the product, from the shop's warranty policies (LEG-02-0115). Inside a tab the tab panel prints the heading. --}}
@if ($rows !== [])
    @if ($bare)
        <div {{ $attributes->class('flex min-w-0 flex-col gap-title-desc') }} data-product-warranty>
    @else
        <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="{{ $id }}-heading" data-product-warranty>
            <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('product_page.warranty.title') }}</h2>
    @endif
        <dl class="card-tile type-body grid grid-cols-2">
            @foreach ($rows as $row)
                <dt class="min-w-0 hyphens-auto break-words p-card-compact">{{ __('product_page.warranty.components.'.$row['component']->value) }}</dt>
                <dd class="min-w-0 break-words p-card-compact font-medium text-text-strong">{{ trans_choice('product_page.warranty.months', $row['months'], ['count' => $row['months']]) }}</dd>
            @endforeach
        </dl>
    @if ($bare)
        </div>
    @else
        </section>
    @endif
@endif
