@if (($contextual ?? []) !== [])
## {!! __('related_links.title') !!}

@foreach ($contextual as $link)
- [{!! $link['name'] !!}]({!! $link['url'] !!})
@endforeach

@endif
