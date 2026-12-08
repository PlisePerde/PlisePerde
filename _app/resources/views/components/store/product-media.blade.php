@props(['gallery' => [], 'name'])

{{-- The pictures of the product (U-01) that give way to the pictures of a chosen value, e.g. the fabric (U-02). --}}
<div x-data="{ pictures: [] }" x-on:product-option-pictures.window="pictures = $event.detail.pictures" {{ $attributes }}>
    <div x-show="pictures.length === 0">
        @if ($gallery !== [])
            <x-store.gallery :images="$gallery" :product-name="$name" />
        @else
            <div class="blueprint-lg relative grid aspect-square place-items-center border border-border" aria-hidden="true">
                <x-store.corner-marks />
                <span class="type-data max-w-5/6 wrap-anywhere border border-border bg-surface px-3 py-1.5 text-center">{{ $name }}</span>
            </div>
        @endif
    </div>
    <template x-if="pictures.length > 0">
        <div class="flex min-w-0 flex-col gap-title-desc" data-option-pictures>
            <div tabindex="0" role="group" aria-label="{{ __('wizard_details.choice_pictures') }}" class="flex aspect-square snap-x snap-mandatory overflow-x-auto overscroll-x-contain border border-border">
                <template x-for="picture in pictures" x-bind:key="picture.url">
                    <img x-bind:src="picture.url" x-bind:srcset="picture.srcset" sizes="(min-width: 1024px) 40vw, 100vw" width="960" height="960" x-bind:alt="picture.alt" loading="lazy" decoding="async" class="size-full shrink-0 snap-center object-cover max-lg:object-contain">
                </template>
            </div>
            <x-store.button variant="link" class="w-fit" x-on:click="pictures = []">{{ __('wizard_details.product_pictures') }}</x-store.button>
        </div>
    </template>
</div>
