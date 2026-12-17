{{-- The gallery strip of the home page (spec 095, "Ana sayfa galeri bölümü"): the grey band of the price section, its dimensioned heading, a sideways strip of photos from every gallery group and the way to the whole gallery. --}}
@php($rule = 'bg-text-strong/50')
<section class="full-bleed mt-section min-w-0 border-y border-border bg-surface-muted py-section" aria-labelledby="home-gallery-title" data-home-gallery>
    <div class="container-page min-w-0">
        <div class="flex min-w-0 flex-col gap-title-desc pb-group lg:flex-row lg:items-center lg:justify-between lg:gap-x-section">
            <div class="flex min-w-0 items-center gap-3">
                <span aria-hidden="true" class="hidden h-8 w-3 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                <h2 id="home-gallery-title" class="type-display min-w-0 text-balance break-words">{{ $block['heading'] }}</h2>
            </div>
            @if (filled($block['intro']))
                <div class="flex min-w-0 items-stretch gap-3 lg:max-w-xl lg:shrink-0">
                    <p class="type-description min-w-0 max-w-prose text-text-muted lg:text-end">{{ $block['intro'] }}</p>
                    <span aria-hidden="true" class="hidden w-8 shrink-0 flex-col items-center lg:flex"><span class="h-px w-3 {{ $rule }}"></span><span class="w-px flex-1 {{ $rule }}"></span><span class="h-px w-3 {{ $rule }}"></span></span>
                </div>
            @endif
        </div>
        <x-store.photo-rail :photos="$block['photos']" :label="$block['heading']" :all-url="$block['path']" :all-label="__('shopping.section.view_all')" />
    </div>
</section>
