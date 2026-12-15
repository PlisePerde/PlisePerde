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


@foreach ($slides as $slide)
## {!! $slide['title'] !!}

@if ($slide['eyebrow'] !== null)
{!! $slide['eyebrow'] !!}

@endif
@if ($slide['text'] !== null)
{!! $slide['text'] !!}

@endif
@foreach ($slide['buttons'] as $button)
- [{!! $button['label'] !!}]({!! $button['url'] !!})
@endforeach

@endforeach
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

@if ($finder !== null)
## {!! $finder['title'] !!}

@foreach ($finder['needs'] as $need)
### {!! $need['title'] !!}

@if ($need['text'] !== null)
{!! $need['text'] !!}

@endif
@foreach ($need['picks'] as $pick)
- [{!! $pick['name'] !!}]({!! $pick['url'] !!}): {!! $pick['reason'] !!}
@foreach ($pick['facts'] as $fact)
  - {!! $fact['label'] !!}: {!! $fact['value'] !!}
@endforeach
@endforeach

@endforeach
@endif
@if ($categories !== [])
## {!! $models['title'] !!}

{!! $models['intro'] !!}

@foreach ($categories as $category)
- [{!! $category['name'] !!}]({!! $category['url'] !!})@if ($category['description'] !== null): {!! $category['description'] !!}@endif

@endforeach

@if ($models['all'] !== null)
[{!! $models['all']['label'] !!}]({!! $models['all']['url'] !!})

@endif

@endif
@if ($prices !== null)
## {!! $prices['title'] !!}

{!! $prices['intro'] !!}

@foreach ($prices['groups'] as $group)
### [{!! $group['name'] !!}]({!! $group['url'] !!})

@forelse ($group['products'] as $product)
- [{!! $product['name'] !!}]({!! $product['url'] !!})@if ($product['price'] !== null) — {!! $product['price'] !!}@endif

@empty
{!! __('store.home.new_tab_empty') !!}
@endforelse

@endforeach
@elseif ($products !== [])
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
