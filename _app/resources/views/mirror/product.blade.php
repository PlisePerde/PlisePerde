# {!! $name !!}

@if ($intro !== null)
> {!! $intro !!}@if ($vatLabel !== null) ({!! $vatLabel !!})@endif

@elseif ($vatLabel !== null)
> {!! $vatLabel !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}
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

@include('mirror.partials.contact')
