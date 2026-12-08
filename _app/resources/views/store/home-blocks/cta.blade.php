<section class="section-space-top min-w-0">
    <div class="blueprint relative flex min-w-0 flex-wrap items-center justify-between gap-group border border-border p-hero">
        <x-store.corner-marks />
        <x-store.title-block class="max-w-prose" :title="$block['title']" :eyebrow="isset($block['eyebrow']) ? collect([$number, $block['eyebrow']])->filter()->implode(' / ') : null" />
        <x-store.button variant="dark" :href="$block['button_url']">{{ $block['button_label'] }}<x-store.icon name="arrow-right" size="sm" /></x-store.button>
    </div>
</section>
