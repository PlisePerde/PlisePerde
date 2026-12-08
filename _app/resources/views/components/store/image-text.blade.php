@props(['block'])

<div class="grid min-w-0 grid-cols-1 gap-stack border border-border p-card md:grid-cols-2 md:items-center">
    @if ($block['image'] !== null)
        <x-store.responsive-image :image="$block['image']" :alt="$block['alt']" sizes="(min-width: 768px) 50vw, 100vw" loading="lazy" :class="'h-auto w-full object-cover '.($block['side'] === 'right' ? 'md:order-2' : '')" />
    @endif
    <div class="flex min-w-0 flex-col gap-title-desc">
        @isset($block['title'])
            <h2 class="type-section-title">{{ $block['title'] }}</h2>
        @endisset
        <x-store.prose>{{ \App\Services\Content\RichText::render($block['text']) }}</x-store.prose>
    </div>
</div>
