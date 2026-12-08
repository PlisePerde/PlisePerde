# {!! $name !!}

@if ($intro !== null)
> {!! $intro !!}@if ($vatLabel !== null) ({!! $vatLabel !!})@endif

@elseif ($vatLabel !== null)
> {!! $vatLabel !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}
@if ($category !== null)
- {!! __('mirror_rich.category') !!}: [{!! $category['name'] !!}]({!! $category['url'] !!})
@endif
@foreach ($facts as $label => $value)
- {!! $label !!}: {!! $value !!}
@endforeach

@if ($description !== null)
## {!! __('mirror.description') !!}

{!! $description !!}

@endif
@if ($specifications !== '')
## {!! __('mirror.specifications') !!}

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
@if ($assurances !== [] || $delivery !== null)
## {!! __('mirror_rich.assurances') !!}

@foreach ($assurances as $item)
- {!! $item['label'] !!}: {!! $item['text'] !!}
@endforeach
@if ($delivery !== null)
- {!! __('mirror_rich.delivery') !!}: {!! $delivery !!}
@endif

@endif
@if ($safety !== [])
## {!! __('mirror_rich.safety') !!}

@foreach ($safety as $text)
- {!! $text !!}
@endforeach

@endif
@if ($certificates !== [])
## {!! __('mirror_rich.certificates') !!}

@foreach ($certificates as $name)
- {!! $name !!}
@endforeach

@endif
@include('mirror.partials.faq')
@if ($questions !== [])

## {!! __('mirror_content.questions') !!}

@foreach ($questions as $item)
### {!! $item['question'] !!}

@if ($item['edited'])
_{!! __('reviews.edited_for_privacy') !!}_

@endif
{!! $answerer !!}: {!! $item['answer'] !!}

@endforeach
@endif

@include('mirror.partials.related')
@include('mirror.partials.contact')
