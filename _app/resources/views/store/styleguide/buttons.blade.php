@php
    $variants = ['primary', 'secondary', 'dark', 'ghost', 'danger', 'link'];
    $sizes = ['sm', 'md', 'lg'];
@endphp

<div class="flex flex-col gap-6" data-styleguide-buttons>
    <h3 class="heading-card">Buttons: variant by size</h3>
    <div class="specimens">
        @foreach ($variants as $variant)
            <div class="flex flex-wrap items-center gap-3">
                <span class="w-20 tabular-nums text-xs text-gray-600">{{ $variant }}</span>
                @foreach ($sizes as $size)
                    <x-store.button :variant="$variant" :size="$size">Button size {{ $size }}</x-store.button>
                @endforeach
                <x-store.button :variant="$variant" aria-disabled="true">disabled</x-store.button>
                <x-store.button :variant="$variant" aria-busy="true"><x-store.icon name="arrow-path" size="sm" class="animate-spin motion-reduce:animate-none" />busy</x-store.button>
            </div>
        @endforeach
        <div class="flex flex-wrap items-center gap-3">
            <span class="w-20 tabular-nums text-xs text-gray-600">icon</span>
            <x-store.icon-button icon="x-mark" label="Close" />
            <x-store.icon-button icon="heart" label="Favourite" variant="outline" />
            <x-store.button variant="secondary"><x-store.icon name="share" size="sm" />With icon</x-store.button>
        </div>
        <x-store.button class="w-full sm:w-auto">Full width on a phone</x-store.button>
    </div>
</div>
