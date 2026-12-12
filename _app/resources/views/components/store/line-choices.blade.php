@props(['choices' => []])

@if ($choices !== [])
    <ul role="list" {{ $attributes->class('type-caption flex min-w-0 flex-wrap gap-x-3') }} data-line-choices>
        @foreach ($choices as $choice)
            {{-- "Group: value": the group name is set in bold. --}}
            @php $parts = explode(': ', (string) $choice, 2); @endphp
            <li class="min-w-0 break-words wrap-anywhere">@if (count($parts) === 2)<strong>{{ $parts[0] }}:</strong> {{ $parts[1] }}@else{{ $choice }}@endif</li>
        @endforeach
    </ul>
@endif
