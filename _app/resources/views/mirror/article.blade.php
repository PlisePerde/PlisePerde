# {!! $title !!}

@if ($summary !== null)
> {!! $summary !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}
@if (($trail ?? '') !== '')
- {!! __('store.breadcrumb') !!}: {!! $trail !!}
@endif
@foreach ($facts as $label => $value)
- {!! $label !!}: {!! $value !!}
@endforeach

{!! $body !!}

@include('mirror.partials.faq')

@if ($related !== [])
## {!! __('mirror.related') !!}

@foreach ($related as $link)
- [{!! $link['name'] !!}]({!! $link['url'] !!})
@endforeach

@endif
@include('mirror.partials.contact')
