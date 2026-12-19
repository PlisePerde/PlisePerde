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


@foreach ($order as $section)
@if ($section === 'slider')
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
@elseif ($section === 'campaign')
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
@elseif ($section === 'ticker')
@if ($ticker !== [])
## {!! __('store.home.ticker_label') !!}

@foreach ($ticker as $item)
- {!! $item['title'] !!}: {!! $item['text'] !!}
@endforeach

@endif
@elseif ($section === 'categories')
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
@elseif ($section === 'products')
@if ($prices !== null)
## {!! $prices['title'] !!}

{!! $prices['intro'] !!}

@foreach ($prices['groups'] as $group)
### [{!! $group['name'] !!}]({!! $group['url'] !!})

@if ($group['guide'] !== null)
[{!! $group['guide']['title'] !!}]({!! $group['guide']['url'] !!})

@endif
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
@elseif ($section === 'fabric_finder')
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
@if ($finder['mounting'] !== null)
## {!! $finder['mounting']['title'] !!}

@if ($finder['mounting']['summary'] !== null)
{!! $finder['mounting']['summary'] !!}

@endif
- [{!! $finder['mounting']['name'] !!}]({!! $finder['mounting']['url'] !!})

@endif
@endif
@elseif ($section === 'gallery')
@if ($gallery !== null)
## {!! $gallery['title'] !!}

@if ($gallery['intro'] !== null)
{!! $gallery['intro'] !!}

@endif
@foreach ($gallery['photos'] as $photo)
- ![{!! $photo['alt'] !!}]({!! $photo['url'] !!}) ({!! $photo['group'] !!})
@endforeach

[{!! __('shopping.section.view_all') !!}]({!! $gallery['all'] !!})

@endif
@elseif ($section === 'store_reviews')
@foreach ($storeReviews as $column)
## {!! $column['title'] !!}

@if ($column['score'] !== null)
{!! $column['score'] !!}

@endif
@foreach ($column['reviews'] as $review)
- {!! $review['line'] !!}@if ($review['text'] !== ''): {!! $review['text'] !!}@endif

@if ($review['reply'] !== null)
  - {!! __('store.store_reviews.reply') !!}: {!! $review['reply'] !!}
@endif
@if ($review['product'] !== null)
  - [{!! $review['product']['label'] !!}]({!! $review['product']['url'] !!})
@endif
@endforeach

@if ($column['all'] !== null)
[{!! __('product_reviews.page.all') !!}]({!! $column['all'] !!})

@endif
@endforeach
@elseif ($section === 'blog')
@if ($blog !== null)
## {!! $blog['title'] !!}

@if ($blog['intro'] !== null)
{!! $blog['intro'] !!}

@endif
@foreach ($blog['posts'] as $post)
- [{!! $post['title'] !!}]({!! $post['url'] !!})@if ($post['date'] !== null) ({!! $post['date'] !!})@endif@if ($post['excerpt'] !== null): {!! $post['excerpt'] !!}@endif

@endforeach

@if ($blog['all'] !== null)
[{!! __('blog.all_posts') !!}]({!! $blog['all'] !!})

@endif
@endif
@elseif ($section === 'about')
@if ($about !== null)
## {!! $about['title'] !!}

@if ($about['subtitle'] !== null)
### {!! $about['subtitle'] !!}

@endif
@foreach ($about['paragraphs'] as $paragraph)
{!! $paragraph !!}

@endforeach
@foreach ($about['facts'] as $fact)
- {!! $fact['label'] !!}: {!! $fact['value'] !!}
@endforeach
@if ($about['link'] !== null)

[{!! $about['link']['label'] !!}]({!! $about['link']['url'] !!})
@endif

@endif
@endif
@endforeach
@include('mirror.partials.faq')

@if ($article !== null)
## {!! $article['title'] !!}

{!! $article['body'] !!}

@endif

@if ($guides !== [])
## {!! __('mirror_content.guides') !!}

@foreach ($guides as $guide)
- [{!! $guide['name'] !!}]({!! $guide['url'] !!})
@endforeach

@endif
@include('mirror.partials.contact')
