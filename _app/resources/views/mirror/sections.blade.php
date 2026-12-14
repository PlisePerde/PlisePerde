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

@foreach ($sections as $section)
@if ($section['heading'] !== null)
## {!! $section['heading'] !!}

@endif
@if ($section['text'] !== null)
{!! $section['text'] !!}

@endif
@foreach ($section['items'] as $item)
- {!! $item !!}
@endforeach

@endforeach
@include('mirror.partials.faq')

@if ($withContact)
@include('mirror.partials.contact')
@endif
