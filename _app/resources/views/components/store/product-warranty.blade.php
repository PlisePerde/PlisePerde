@props(['rows' => [], 'id' => 'warranty', 'bare' => false, 'link' => null])

{{-- The warranty period of each component of the product, from the shop's warranty policies (LEG-02-0115). Inside a tab the tab panel prints the heading,
     and the periods stand as figure tiles on hairlines with the warranty text's link under them (DS-45p); on its own the block keeps its list. --}}
@if ($rows !== [])
    @if ($bare)
        <div {{ $attributes->class('flex min-w-0 flex-col gap-stack') }} data-product-warranty>
    @else
        <section {{ $attributes->class('container-page flex min-w-0 flex-col gap-title-desc pb-section') }} aria-labelledby="{{ $id }}-heading" data-product-warranty>
            <h2 id="{{ $id }}-heading" class="type-section-title">{{ __('product_page.warranty.title') }}</h2>
    @endif
        @if ($bare)
            <dl @class(['grid gap-px border border-border bg-border', 'grid-cols-2' => count($rows) === 2 || count($rows) === 4, 'grid-cols-3' => count($rows) === 3, 'lg:grid-cols-4' => count($rows) === 4]) data-warranty-tiles>
                @foreach ($rows as $row)
                    <div class="flex min-w-0 flex-col gap-title-desc bg-surface p-card-compact sm:p-card" data-warranty-part="{{ $row['component']->value }}">
                        <dt class="type-label hyphens-auto break-words text-text-muted">{{ __('product_page.warranty.components.'.$row['component']->value) }}</dt>
                        <dd class="flex min-w-0 flex-wrap items-baseline gap-x-1.5">
                            <span class="type-price-lg tabular-nums text-text-strong">{{ $row['months'] }}</span>
                            <span class="type-body text-text-muted">{{ trans_choice('product_page.warranty.unit', $row['months']) }}</span>
                        </dd>
                    </div>
                @endforeach
            </dl>
            @if ($link !== null)
                <x-store.link :href="$link['url']" class="tap inline-flex items-center gap-1.5 self-start underline" data-warranty-link>{{ $link['label'] }}<x-store.icon name="arrow-right" size="sm" /></x-store.link>
            @endif
        @else
        <dl class="card-tile type-body grid grid-cols-2">
            @foreach ($rows as $row)
                <dt class="min-w-0 hyphens-auto break-words p-card-compact">{{ __('product_page.warranty.components.'.$row['component']->value) }}</dt>
                <dd class="min-w-0 break-words p-card-compact font-medium text-text-strong">{{ trans_choice('product_page.warranty.months', $row['months'], ['count' => $row['months']]) }}</dd>
            @endforeach
        </dl>
        @endif
    @if ($bare)
        </div>
    @else
        </section>
    @endif
@endif
