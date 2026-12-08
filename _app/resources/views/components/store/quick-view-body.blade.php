@props(['productName', 'url', 'price' => null, 'compareAt' => null, 'image' => null, 'options' => [], 'heading' => null, 'summary' => null, 'notes' => [], 'startingFrom' => false])

{{-- The inside of a quick view dialog: picture, name, price, short text, the options still to be chosen on the page, the add-to-cart slot and the way to the full page. --}}
<div {{ $attributes->class('grid min-w-0 gap-grid-gap sm:grid-cols-2') }}>
    <div class="blueprint-lg relative flex aspect-square items-center justify-center">
        @if ($image !== null)
            <x-store.responsive-image :image="$image" :alt="$image->alt !== '' ? $image->alt : $productName" sizes="(min-width: 640px) 384px, 100vw" loading="lazy" class="size-full object-cover" />
        @else
            <span class="type-eyebrow">{{ __('commerce.quick_view.no_image') }}</span>
        @endif
    </div>
    <div class="flex min-w-0 flex-col gap-stack">
        @if ($heading !== null)
            <h3 class="type-card-title wrap-anywhere">{{ $heading }}</h3>
        @endif
        @if ($price !== null)
            <x-store.price :amount="$price" :compare-at="$compareAt" :starting-from="$startingFrom" size="lg" />
        @endif
        @if ($notes !== [])
            <ul role="list" class="type-caption flex flex-col gap-list-item">
                @foreach ($notes as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        @endif
        @if ($summary !== null)
            <p class="type-body break-words">{{ $summary }}</p>
        @endif
        @if ($options !== [])
            <dl class="flex flex-col gap-3" aria-label="{{ __('commerce.quick_view.options') }}">
                @foreach ($options as $option)
                    <div class="flex flex-col gap-1">
                        <dt class="type-eyebrow">{{ $option['label'] }}</dt>
                        <dd class="flex flex-wrap gap-2">
                            @foreach ($option['values'] as $value)
                                <x-store.tag :label="$value" />
                            @endforeach
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif
        @if (! $slot->isEmpty())
            <div class="flex flex-col gap-2">{{ $slot }}</div>
        @endif
        <x-store.link :href="$url" standalone class="type-body underline">{{ __('commerce.quick_view.details') }}</x-store.link>
    </div>
</div>
