@props(['choices' => []])

@if ($choices !== [])
    <ul role="list" {{ $attributes->class('type-caption flex min-w-0 flex-wrap gap-x-3') }} data-line-choices>
        @foreach ($choices as $choice)
            <li class="min-w-0 break-words wrap-anywhere">{{ $choice }}</li>
        @endforeach
    </ul>
@endif
