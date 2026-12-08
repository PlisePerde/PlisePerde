@props(['rows'])

@if ($rows !== [])
    <ul {{ $attributes->class('flex w-full min-w-0 flex-col gap-title-desc-tight') }} data-applied-discounts>
        @foreach ($rows as $row)
            <li class="type-body flex min-w-0 flex-wrap items-baseline justify-between gap-x-4">
                <span class="min-w-0 wrap-anywhere">{{ $row['title'] }}</span>
                @if ($row['amount'] !== null)
                    <span class="type-price ms-auto max-w-full wrap-anywhere text-success">−{{ $row['amount'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@endif
