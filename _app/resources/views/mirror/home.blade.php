# {!! $brand !!}

@if ($slogan !== null)
> {!! $slogan !!}

@endif
- {!! __('mirror.url') !!}: {!! $canonical !!}

## {!! __('mirror_content.categories') !!}

@foreach ($categories as $category)
- [{!! $category['name'] !!}]({!! $category['url'] !!})
@endforeach

@include('mirror.partials.contact')
