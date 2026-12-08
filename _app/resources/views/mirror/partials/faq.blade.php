@if ($faq !== [])
## {!! __('mirror.faq') !!}

@foreach ($faq as $item)
### {!! $item['question'] !!}

{!! $item['answer'] !!}

@endforeach
@endif
