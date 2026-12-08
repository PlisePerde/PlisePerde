@php
    $mediaIcons = ['home', 'shopping-bag', 'magnifying-glass', 'user', 'check-circle', 'exclamation-triangle'];
    $ratioColumns = ['use' => 'Use', 'ratio' => 'Ratio', 'token' => 'Token', 'focal' => 'Focal point', 'budget' => 'Budget'];
    $ratioRows = [
        ['use' => 'Product card and gallery', 'ratio' => '1 / 1', 'token' => 'aspect-product', 'focal' => 'Centre: the whole blind inside the frame', 'budget' => '40 KB at 600 px'],
        ['use' => 'Category and blog card', 'ratio' => '4 / 3', 'token' => 'aspect-card', 'focal' => 'Rule of thirds: window on the left or right third', 'budget' => '60 KB at 800 px'],
        ['use' => 'Campaign banner', 'ratio' => '21 / 9', 'token' => 'aspect-hero', 'focal' => 'Subject in the middle third; text side stays quiet', 'budget' => '150 KB at 1600 px'],
        ['use' => 'Video poster', 'ratio' => '16 / 9', 'token' => 'aspect-video', 'focal' => 'Centre; keep the play button area clear', 'budget' => '90 KB at 1200 px'],
        ['use' => 'Fabric close-up and lifestyle', 'ratio' => '3 / 4', 'token' => 'aspect-portrait', 'focal' => 'Pleats fill the frame; fabric edge visible', 'budget' => '30 KB at 480 px'],
    ];
    $logoRules = [
        ['Clear space', 'Keep the height of the brand square free on every side of the logo.'],
        ['Minimum size', 'Never smaller than 24 px tall; below 96 px wide use the compact mark.'],
        ['Colour', 'The logo file from settings, or the brand name with the primary square. On a dark surface use the mono variant.'],
        ['Settings', 'The logo, the brand name and the colour come from the general settings, never from the template.'],
    ];
    $logoMisuse = ['Do not stretch, skew or rotate the logo.', 'Do not recolour it outside the primary and mono variants.', 'Do not place it on a photo without a quiet, evenly lit area.', 'Do not add shadows, outlines or effects.', 'Do not crop it or let it touch the edge of the screen.'];
    $photoRules = [
        ['Light', 'Natural daylight through the blind; no flash, no tinted filters.'],
        ['Setting', 'Real homes with real window frames, not studio renders; show the blind closed, half open and open.'],
        ['Fabric', 'Close-ups show weave and translucency in raking light; keep the colour true to the sample.'],
        ['People', 'Optional; never looking at the camera; no stock-photo poses.'],
        ['Edit', 'Light correction only; no heavy retouching of colours, no added reflections.'],
    ];
    $imageRules = [
        ['Alt text', 'Product name plus colour and what is shown: "White pleated blind, half open, living room". Decorative images use alt="".'],
        ['Formats', 'AVIF first, WebP second, JPEG as the last fallback, through x-store.responsive-image.'],
        ['srcset and sizes', 'Four widths per image (480, 800, 1200, 1600 px); sizes states the real slot width, for example (min-width: 1024px) 25vw, 50vw.'],
        ['Dimensions', 'width and height always set, so the layout never jumps (CLS 0).'],
        ['Loading', 'The first image on a page: fetchpriority="high", no lazy loading. Every other image: loading="lazy" and decoding="async".'],
        ['Focal point', 'Set in the media library; object-cover crops around it, so the subject survives every ratio.'],
        ['Budget', 'See the table above: a page of eight product cards stays under 400 KB of images on first view.'],
    ];
    $ruleColumns = ['rule' => 'Rule', 'text' => 'What it says'];
    $rows = static fn (array $pairs): array => array_map(static fn (array $pair): array => ['rule' => $pair[0], 'text' => $pair[1]], $pairs);
@endphp

<div class="flex flex-col gap-6" data-guidelines-media>
    <x-store.section-heading number="05" eyebrow="Media" title="Media foundations" />

    <div class="specimens max-w-3xl">
        <div class="flex flex-col gap-3" data-media-logo>
            <h3 class="heading-card">Logo</h3>
            <p class="max-w-prose text-gray-700">One logo, three treatments. The same component draws all of them; the brand name stands in until a logo file is uploaded.</p>
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <li class="flex flex-col gap-2 border border-gray-200 p-4"><x-store.brand-mark /><span class="tabular-nums text-xs text-gray-600">full · default</span></li>
                <li class="flex flex-col gap-2 border border-gray-200 p-4"><x-store.brand-mark class="h-6" /><span class="tabular-nums text-xs text-gray-600">compact · h-6, 24px minimum</span></li>
                <li class="flex flex-col gap-2 bg-surface-inverse p-4 text-text-inverse"><x-store.brand-mark class="brightness-0 invert" /><span class="tabular-nums text-xs">mono · light on dark</span></li>
            </ul>
            <div class="border border-dashed border-gray-300 p-6" data-media-clear-space>
                <div class="border border-gray-200 p-3"><x-store.brand-mark /></div>
                <p class="pt-2 tabular-nums text-xs text-gray-600">clear space: the height of the brand square on all four sides</p>
            </div>
            <x-store.data-table caption="Logo rules" :columns="$ruleColumns" :rows="$rows($logoRules)" />
            <ul class="flex list-disc flex-col gap-1 ps-5 text-sm" data-media-misuse>
                @foreach ($logoMisuse as $misuse)
                    <li>{{ $misuse }}</li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-col gap-3" data-media-icons>
            <h3 class="heading-card">Icons</h3>
            <p class="max-w-prose text-gray-700">Heroicons, drawn inline as SVG through x-store.icon: outline style, 1.5 px stroke, <code class="tabular-nums">currentColor</code>, so an icon always takes the colour of its text and survives forced-colours mode. No icon font. An icon next to text is <code class="tabular-nums">aria-hidden</code>; an icon that stands alone carries a label.</p>
            @include('store.styleguide.partials.icon-scale')
            <ul class="flex flex-wrap gap-4">
                @foreach ($mediaIcons as $iconName)
                    <li class="flex flex-col items-center gap-1"><x-store.icon :name="$iconName" size="lg" /><span class="tabular-nums text-xs text-gray-600">{{ $iconName }}</span></li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-col gap-3" data-media-illustration>
            <h3 class="heading-card">Illustration</h3>
            <p class="max-w-prose text-gray-700">A drawing, never a photo, and it says so. Blueprint style: 1 px lines on the grid, one ink colour and the primary blue for the part being explained, square ends, no gradients, no shadows, no people. Used for measuring help, the size guide and the product preview.</p>
            <div class="flex flex-wrap gap-4">
                <div class="w-56"><x-store.blind-preview :width-mm="1200" :height-mm="1500" /></div>
                <div class="w-56"><x-store.blind-preview :width-mm="900" :height-mm="600" /></div>
            </div>
        </div>

        <div class="flex flex-col gap-3" data-media-photography>
            <h3 class="heading-card">Photography</h3>
            <p class="max-w-prose text-gray-700">Made-to-measure pleated blinds in real rooms: daylight, honest fabric, a window that looks lived in. The picture sells the fit, so the blind is always complete in the frame.</p>
            <x-store.data-table caption="Photo art direction" :columns="$ruleColumns" :rows="$rows($photoRules)" />
            <ul class="grid grid-cols-2 gap-4 lg:grid-cols-5" data-media-ratios>
                @foreach ([['aspect-product', '1 / 1'], ['aspect-card', '4 / 3'], ['aspect-hero', '21 / 9'], ['aspect-video', '16 / 9'], ['aspect-portrait', '3 / 4']] as [$ratioClass, $ratioLabel])
                    <li class="flex flex-col gap-1"><span class="{{ $ratioClass }} blueprint relative block overflow-hidden border border-gray-200"><x-store.responsive-image :image="$sampleImage" alt="" sizes="12rem" class="size-full object-cover" /></span><span class="tabular-nums text-xs text-gray-600">{{ $ratioClass }} · {{ $ratioLabel }}</span></li>
                @endforeach
            </ul>
            <x-store.data-table caption="Aspect ratio per use" :columns="$ratioColumns" :rows="$ratioRows" :tabular="['token', 'ratio']" />
            <x-store.data-table caption="Responsive images and alt text" :columns="$ruleColumns" :rows="$rows($imageRules)" />
        </div>
    </div>
</div>
