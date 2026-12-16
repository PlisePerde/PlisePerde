# {!! $name !!}

@if ($tagline !== null)
**{!! $tagline !!}**

@endif
@if ($intro !== null)
> {!! $intro !!}@if ($vatLabel !== null) ({!! $vatLabel !!})@endif

@elseif ($vatLabel !== null)
> {!! $vatLabel !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}
@if (($trail ?? '') !== '')
- {!! __('store.breadcrumb') !!}: {!! $trail !!}
@endif
@if ($category !== null)
- {!! __('mirror_rich.category') !!}: [{!! $category['name'] !!}]({!! $category['url'] !!})
@endif
@foreach ($facts as $label => $value)
- {!! $label !!}: {!! $value !!}
@endforeach

@if ($description !== null)
## {!! __('product_page.tabs.description_heading', ['name' => $name]) !!}

{!! $description !!}

@endif
@if ($specifications !== '')
## {!! __('product_page.tabs.specs_heading', ['name' => $name]) !!}

{!! $specifications !!}

@endif
@if ($options !== [])
## {!! __('mirror.options') !!}

@foreach ($options as $group => $values)
- {!! $group !!}: {!! implode(', ', $values) !!}
@endforeach

@endif
@if ($steps !== [])
## {!! __('mirror_rich.how_to_order') !!}

@foreach ($steps as $step)
{!! $loop->iteration !!}. {!! $step !!}
@endforeach

@endif
@if ($assurances !== [] || $delivery !== null || $policyLinks !== [])
## {!! __('mirror_rich.assurances') !!}

@foreach ($assurances as $item)
- {!! $item['label'] !!}: {!! $item['text'] !!}
@endforeach
@if ($delivery !== null)
- {!! __('mirror_rich.delivery') !!}: {!! $delivery !!}
@endif
@foreach ($policyLinks as $link)
- [{!! $link['label'] !!}]({!! $link['url'] !!})
@endforeach

@endif
@if ($safety !== [])
## {!! __('mirror_rich.safety') !!}

@foreach ($safety as $text)
- {!! $text !!}
@endforeach

@endif
@if ($limitations !== null)
## {!! __('wizard_details.limitations_title') !!}

{!! $limitations !!}

@endif
@if ($certificates !== [])
## {!! __('mirror_rich.certificates') !!}

@foreach ($certificates as $name)
- {!! $name !!}
@endforeach

@endif
@if ($reviews !== [])
## {!! __('store.reviews.title') !!}

@if ($distribution !== [])
{!! __('product_reviews.distribution.label') !!}:

@foreach ($distribution as $stars => $count)
- {!! trans_choice('product_reviews.distribution.stars', $stars, ['count' => $stars]) !!}: {!! $count !!}
@endforeach

@endif
@foreach ($reviews as $review)
### {!! $review['title'] ?? $review['rating'].'/5' !!}

{!! $review['rating'] !!}/5 · {!! $review['author'] !!} · {!! __('store.reviews.verified') !!} · {!! $review['date'] !!}

@if ($review['language'] !== null)
{!! __('product_reviews.written_in', ['language' => $review['language']]) !!}

@endif
@if ($review['choices'] !== [])
{!! __('product_reviews.choices') !!}: {!! implode('; ', $review['choices']) !!}

@endif
@if ($review['edited'])
_{!! __('reviews.edited_for_privacy') !!}_

@endif
@if ($review['body'] !== null)
{!! $review['body'] !!}

@endif
@foreach ($review['photos'] as $photo)
![{!! $photo['alt'] !!}]({!! $photo['url'] !!})

@endforeach
@if ($review['reply'] !== null)
{!! $answerer !!}: {!! $review['reply'] !!}

@endif
@endforeach
@endif
@include('mirror.partials.faq')
@if ($questions !== [])

## {!! __('mirror_content.questions') !!}

@foreach ($questions as $item)
### {!! $item['question'] !!}

{!! $item['author'] !!} · {!! $item['asked'] !!}

@if ($item['edited'])
_{!! __('reviews.edited_for_privacy') !!}_

@endif
{!! $answerer !!} · {!! $item['answered'] !!}: {!! $item['answer'] !!}

@endforeach
@endif

@if ($similar !== [])

## {!! __('store.specs.similar') !!}

@foreach ($similar as $item)
- [{!! $item['name'] !!}]({!! $item['url'] !!})
@endforeach

@endif
@include('mirror.partials.related')
@include('mirror.partials.contact')
