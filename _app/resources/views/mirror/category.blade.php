# {!! $name !!}

@if ($description !== null)
{!! $description !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}

## {!! __('mirror.products') !!}

@foreach ($products as $product)
- [{!! $product['name'] !!}]({!! $product['url'] !!})@if ($product['price'] !== null) — {!! $product['price'] !!}@endif

@endforeach

@include('mirror.partials.faq')

@include('mirror.partials.contact')
