# {!! $brand !!}

@if ($slogan !== null)
> {!! $slogan !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}

## {!! __('mirror_rich.summary') !!}

@if ($summary !== null)
{!! $summary !!}

@endif
{!! __('mirror_rich.about_text', ['brand' => $brand]) !!}@if ($serviceArea !== null) {!! $serviceArea !!}@endif


@if ($campaign !== null)
## {!! $campaign['title'] !!}

@if ($campaign['eyebrow'] !== null)
{!! $campaign['eyebrow'] !!}

@endif
@if ($campaign['body'] !== null)
{!! $campaign['body'] !!}

@endif
@foreach ($campaign['buttons'] as $button)
- [{!! $button['label'] !!}]({!! $button['url'] !!})
@endforeach

@endif
## {!! __('mirror_rich.how_to_order') !!}

@foreach ($steps as $step)
{!! $loop->iteration !!}. {!! $step !!}
@endforeach

@if ($categories !== [])
## {!! __('mirror_content.categories') !!}

@foreach ($categories as $category)
- [{!! $category['name'] !!}]({!! $category['url'] !!})@if ($category['description'] !== null): {!! $category['description'] !!}@endif

@endforeach

@endif
@if ($products !== [])
## {!! __('mirror.products') !!}

@foreach ($products as $product)
- [{!! $product['name'] !!}]({!! $product['url'] !!})@if ($product['price'] !== null) — {!! $product['price'] !!}@endif

@if ($product['intro'] !== null)
  {!! $product['intro'] !!}
@endif
@endforeach

@endif
@if ($guides !== [])
## {!! __('mirror_content.guides') !!}

@foreach ($guides as $guide)
- [{!! $guide['name'] !!}]({!! $guide['url'] !!})
@endforeach

@endif
@if ($posts !== [])
## {!! __('mirror_rich.latest_posts') !!}

@foreach ($posts as $post)
- [{!! $post['title'] !!}]({!! $post['url'] !!})@if ($post['date'] !== null) ({!! $post['date'] !!})@endif@if ($post['excerpt'] !== null): {!! $post['excerpt'] !!}@endif

@endforeach

@endif
@include('mirror.partials.contact')
