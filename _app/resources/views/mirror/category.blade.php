# {!! $name !!}

@if ($description !== null)
{!! $description !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}
@foreach ($facts as $fact)
- {!! $fact !!}
@endforeach

## {!! __('mirror.products') !!}

@foreach ($products as $product)
- [{!! $product['name'] !!}]({!! $product['url'] !!})@if ($product['price'] !== null) — {!! $product['price'] !!}@endif

@if ($product['intro'] !== null)
  {!! $product['intro'] !!}
@endif
@endforeach

@include('mirror.partials.faq')

@if ($others !== [])
## {!! __('mirror_rich.other_categories') !!}

@foreach ($others as $other)
- [{!! $other['name'] !!}]({!! $other['url'] !!})
@endforeach

@endif
@include('mirror.partials.related')
@include('mirror.partials.contact')
