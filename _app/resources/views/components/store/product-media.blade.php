@props(['gallery' => [], 'video' => null, 'name', 'badges' => [], 'topEnd' => null, 'topEndHint' => null])

{{-- The pictures of the product (U-01) that give way to the pictures of a chosen value, e.g. the fabric (U-02). --}}
<div x-data="{ pictures: [] }" x-on:product-option-pictures.window="pictures = $event.detail.pictures" {{ $attributes }}>
    <div x-show="pictures.length === 0">
        @if ($gallery !== [] || $video !== null)
            <x-store.gallery :images="$gallery" :video="$video" :product-name="$name" :badges="$badges" :top-end="$topEnd" :top-end-hint="$topEndHint" />
        @else
            <div class="blueprint-lg relative grid aspect-square place-items-center border border-border" aria-hidden="true">
                <x-store.corner-marks />
                @if ($badges !== [])
                <ul role="list" class="pointer-events-none absolute inset-s-3 top-3 z-(--z-local) flex max-w-3/5 flex-wrap gap-2" data-media-badges>
                    @foreach ($badges as $variant => $label)
                        <li><x-store.badge :variant="$variant">{{ $label }}</x-store.badge></li>
                    @endforeach
                </ul>
                @endif
                @if ($topEnd !== null)
                    <div class="absolute inset-e-3 top-3 z-(--z-local)" data-media-top-end>
                        <x-store.tooltip id="media-top-end-tip" :text="$topEndHint" placement="bottom">
                            <span tabindex="0" class="inline-flex"><x-store.badge variant="made-to-measure">{{ $topEnd }}</x-store.badge></span>
                        </x-store.tooltip>
                    </div>
                @endif
                <span class="type-data max-w-5/6 wrap-anywhere border border-border bg-surface px-3 py-1.5 text-center">{{ $name }}</span>
            </div>
        @endif
    </div>
    <template x-if="pictures.length > 0">
        <div class="flex min-w-0 flex-col gap-title-desc" data-option-pictures>
            <div tabindex="0" role="group" aria-label="{{ __('wizard_details.choice_pictures') }}" class="flex aspect-square snap-x snap-mandatory overflow-x-auto overscroll-x-contain border border-border">
                <template x-for="picture in pictures" x-bind:key="picture.url">
                    <img x-bind:src="picture.url" x-bind:srcset="picture.srcset" sizes="(min-width: 1024px) 40vw, 100vw" width="960" height="960" alt="" x-bind:alt="picture.alt" x-bind:title="picture.alt || null" loading="lazy" decoding="async" class="size-full shrink-0 snap-center object-cover max-lg:object-contain">
                </template>
            </div>
            <x-store.button variant="link" class="w-fit" x-on:click="pictures = []">{{ __('wizard_details.product_pictures') }}</x-store.button>
        </div>
    </template>
</div>
