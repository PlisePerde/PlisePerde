@props(['variant' => 'full', 'name', 'href' => null, 'picture' => null, 'meta' => [], 'choices' => [], 'unitPrice' => null, 'total' => null, 'issues' => [], 'zoomPicture' => false, 'room' => null])

@php
    $variant = in_array($variant, ['full', 'compact', 'summary'], true) ? $variant : 'full';
    // The picture is a responsive image, the colour of the fabric when there is no photograph, or false for the empty drawing.
    $colour = is_string($picture) ? $picture : null;
    $image = is_string($picture) || $picture === false ? null : $picture;
    $lines = array_values(array_filter((array) $meta, static fn (mixed $line): bool => filled($line)));
@endphp

{{-- One line of a cart, a mini cart or an order summary (spec 064). Each issue is a message or ['message', 'url', 'label']. Slots: quantity, actions, notice. The whole name is written, long words break, and the amount of the line keeps its own place. --}}
@if ($variant === 'compact')
    {{-- The mini cart line: picture and name on top, the size and choices on one line, then the quantity and the amount on one row, the remove mark in the top corner. --}}
    <div {{ $attributes->class('relative flex min-w-0 items-start gap-action border-b border-border pb-title-desc') }} data-cart-line="compact">
        @if ($picture !== null)
            <x-store.line-picture :picture="$image" :colour="$colour" :compact="true" />
        @endif
        <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
            <p class="type-item-title min-w-0 pe-11 wrap-anywhere">{{ $name }}</p>
            @php $summary = implode(' · ', [...$lines, ...array_values((array) $choices)]); @endphp
            @if ($summary !== '')
                <p class="type-caption break-words wrap-anywhere" data-line-choices>{{ $summary }}</p>
            @endif
            @foreach ($issues as $issue)
                <div role="alert" tabindex="-1" class="type-caption flex min-w-0 flex-col items-start text-danger" data-line-issue>
                    <p class="min-w-0 wrap-anywhere">{{ is_array($issue) ? $issue['message'] : $issue }}</p>
                    @if (is_array($issue) && filled($issue['url'] ?? null))
                        <x-store.link :href="$issue['url']" :standalone="true" class="underline">{{ $issue['label'] ?? __('store.cart.fix') }}</x-store.link>
                    @endif
                </div>
            @endforeach
            <div class="flex items-end justify-between gap-x-action">
                <div class="flex min-w-0 flex-1 flex-col gap-title-desc-tight">
                    @isset($notice)
                        <div class="type-caption flex min-w-0 flex-col gap-title-desc-tight">{{ $notice }}</div>
                    @endisset
                    @isset($quantity)
                        <div class="min-w-0">{{ $quantity }}</div>
                    @endisset
                </div>
                @if ($total !== null)
                    <p class="type-price ms-auto shrink-0" data-cart-line-total>{{ $total }}</p>
                @endif
            </div>
        </div>
        @isset($actions)
            <div class="absolute -top-2.5 -inset-e-2.5">{{ $actions }}</div>
        @endisset
    </div>
@else
<div {{ $attributes->class(['flex min-w-0 flex-wrap items-start gap-action', 'border-b border-border pb-card' => $variant !== 'summary']) }} data-cart-line="{{ $variant }}">
    @if ($picture !== null)
        <x-store.line-picture :picture="$image" :colour="$colour" :zoom="$zoomPicture" :alt="$name" />
    @endif
    <div class="flex min-w-0 flex-1 basis-40 flex-col gap-title-desc-tight">
        <div class="flex min-w-0 flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <p class="type-item-title min-w-0 wrap-anywhere">
                @if ($href !== null)
                    <x-store.link :href="$href" :mark="false" class="underline-offset-2 hover:underline">{{ $name }}</x-store.link>
                @else
                    {{ $name }}
                @endif
            </p>
            @if (filled($room))
                <p class="type-data min-w-0 break-words wrap-anywhere" data-line-room>{{ $room }}</p>
            @endif
        </div>
        @foreach ($lines as $line)
            <p class="type-data break-words wrap-anywhere">{{ $line }}</p>
        @endforeach
        <x-store.line-choices :choices="$choices" />
        @isset($notice)
            <div class="type-body flex min-w-0 flex-col gap-title-desc-tight">{{ $notice }}</div>
        @endisset
        @foreach ($issues as $issue)
            <div role="alert" tabindex="-1" class="type-body flex min-w-0 flex-col items-start text-danger" data-line-issue>
                <p class="min-w-0 wrap-anywhere">{{ is_array($issue) ? $issue['message'] : $issue }}</p>
                @if (is_array($issue) && filled($issue['url'] ?? null))
                    <x-store.link :href="$issue['url']" :standalone="true" class="underline">{{ $issue['label'] ?? __('store.cart.fix') }}</x-store.link>
                @endif
            </div>
        @endforeach
        @if (isset($quantity) || $total !== null || $unitPrice !== null)
            <div class="flex flex-wrap items-center justify-between gap-action">
                @isset($quantity)
                    <div class="min-w-0">{{ $quantity }}</div>
                @endisset
                @if ($total !== null || $unitPrice !== null)
                    <div class="ms-auto flex shrink-0 flex-col items-end">
                        @if ($unitPrice !== null)
                            <p class="type-price tabular-nums" data-cart-line-unit><span class="sr-only">{{ __('store.wizard.unit_price') }}: </span>{{ $unitPrice }}</p>
                        @endif
                        @if ($total !== null)
                            <p class="type-price" data-cart-line-total>{{ $total }}</p>
                        @endif
                    </div>
                @endif
            </div>
        @endif
        @isset($actions)
            <div class="flex min-w-0 flex-wrap items-center gap-x-4">{{ $actions }}</div>
        @endisset
    </div>
</div>
@endif
