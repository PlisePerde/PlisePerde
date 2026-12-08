@php
    $picture = static fn (string $text, string $fill): string => 'data:image/svg+xml,'.rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="960" height="540"><rect width="960" height="540" fill="'.$fill.'"/><text x="40" y="90" font-size="48" fill="black">'.$text.'</text></svg>');
    $pictures = [
        ['url' => $picture('Living room', 'lightgray'), 'thumb' => $picture('Living room', 'lightgray'), 'alt' => 'Living room with white pleated blinds', 'caption' => 'White pleated blinds in a living room', 'width' => 960, 'height' => 540],
        ['url' => $picture('Bedroom', 'gainsboro'), 'thumb' => $picture('Bedroom', 'gainsboro'), 'alt' => 'Bedroom with blackout blinds', 'caption' => 'Blackout blinds in a bedroom, fitted inside the window recess for a tight edge', 'width' => 960, 'height' => 540],
        ['url' => $picture('Kitchen', 'whitesmoke'), 'thumb' => $picture('Kitchen', 'whitesmoke'), 'alt' => '', 'width' => 960, 'height' => 540],
    ];
    $notes = [
        ['text' => 'Fabrics are cut to the millimetre and cannot be returned once cut.'],
        ['text' => 'Delivery time starts when the payment is confirmed and does not include weekends, public holidays or the days the carrier needs to reach remote areas, which are listed on the delivery page of the shop.'],
    ];
    $transcript = "Welcome to the measuring guide.\n\nFirst, measure the width of the window recess at three heights and write down the smallest value.";
    $samples = '/styleguide-samples/';
    $shortNote = [['text' => 'Short note.']];
    $videoFull = ['title' => 'How to measure', 'file' => 'styleguide/missing.mp4', 'poster' => $picture('Poster', 'lightgray'), 'description' => 'Measuring a window recess in three steps.', 'captions' => [['file' => $samples.'captions.vtt', 'language' => 'en', 'label' => 'English']], 'transcript' => $transcript];
    $videoPlain = ['title' => 'Without captions', 'file' => 'styleguide/missing.mp4'];
    $videoLinked = ['title' => 'Kept on another site', 'url' => 'https://www.example.org/video/', 'description' => 'Opens in a new tab.'];
@endphp

<div class="specimen-groups" data-styleguide-media>
    <section class="flex flex-col gap-6" aria-labelledby="sg-blockquote">
        <h3 id="sg-blockquote" class="heading-card">Blockquote</h3>
        <p class="max-w-prose text-sm text-text-body">A quotation with its credit. Variants: plain, pull and boxed. The blockquote holds the words, the figcaption the author and a linked source. Focus: the source link shows the shared focus ring.</p>
        <div class="specimens">
            <x-store.blockquote author="Ayşe Demir" source="Customer review" url="#main">The pleats close flat and the fabric hides the street completely. Fitted in ten minutes.</x-store.blockquote>
            <x-store.blockquote variant="pull" author="Mehmet Kaya">Light, but never glare.</x-store.blockquote>
            <x-store.blockquote variant="boxed" author="A customer with a very long name that has to wrap on a narrow screen" source="Magazine of Interior Design and Home Textiles, spring issue">A long quotation that runs over several lines so the left alignment, the line length and the spacing of the credit can be reviewed together in the boxed variant. It keeps a readable measure on wide screens.</x-store.blockquote>
            <x-store.blockquote>No credit given. The text stands alone.</x-store.blockquote>
            <div class="max-w-xs"><x-store.blockquote variant="boxed" author="Mobile width" source="Narrow column">Shown at 20rem to review wrapping on a phone.</x-store.blockquote></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-footnote">
        <h3 id="sg-footnote" class="heading-card">Footnote and footnote list</h3>
        <p class="max-w-prose text-sm text-text-body">The mark in the text links to the note, the note links back (doc-noteref, doc-endnotes, doc-backlink). Two groups on one page use different group names so the ids stay unique. Empty lists render nothing.</p>
        <div class="specimens max-w-prose">
            <div class="flex flex-col gap-4">
                <p>Every blind is made to measure<x-store.footnote :number="1" group="sg" /> and delivered within the stated time<x-store.footnote :number="2" group="sg" />.</p>
                <x-store.footnote-list :notes="$notes" group="sg" />
            </div>
            <div class="flex flex-col gap-4">
                <p>A second group on the same page<x-store.footnote :number="1" group="sg2" />.</p>
                <x-store.footnote-list :notes="$shortNote" group="sg2" />
            </div>
            <x-store.footnote-list :notes="[]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-helper-text">
        <h3 id="sg-helper-text" class="heading-card">Helper text</h3>
        <p class="max-w-prose text-sm text-text-body">The one component for small print: a hint, a caption or legal text, in a size (xs, sm) and a tone. With live it becomes a status or, in the danger tone, an alert.</p>
        <div class="specimens max-w-prose">
            <x-store.helper-text>Hint, small, muted.</x-store.helper-text>
            <x-store.helper-text kind="caption">Caption, extra small.</x-store.helper-text>
            <x-store.helper-text kind="legal">Legal text keeps a readable measure and a loose line height. Prices include VAT. The right of withdrawal does not apply to products made to measure, as explained on the returns page.</x-store.helper-text>
            <div class="flex flex-col gap-1">
                <x-store.helper-text tone="subtle">Subtle tone</x-store.helper-text>
                <x-store.helper-text tone="body">Body tone</x-store.helper-text>
                <x-store.helper-text tone="success" :live="true">Success tone, a status region</x-store.helper-text>
                <x-store.helper-text tone="warning">Warning tone</x-store.helper-text>
                <x-store.helper-text tone="danger" :live="true">Danger tone, an alert region</x-store.helper-text>
                <x-store.helper-text size="xs" as="span">Size xs on a span</x-store.helper-text>
                <x-store.helper-text kind="caption" size="sm">Caption lifted to size sm</x-store.helper-text>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-link">
        <h3 id="sg-link" class="heading-card">Link (external, download, icon)</h3>
        <p class="max-w-prose text-sm text-text-body">The shared link keeps its automatic behaviour and gains three optional props: external (new tab with a mark and spoken note), download (file type and size after the text) and icon (leading or trailing). Focus: every link shows the shared focus ring; use Tab to review it.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <x-store.link href="#main" class="tap inline-flex items-center underline underline-offset-2">Plain link</x-store.link>
                <x-store.link href="https://www.example.org/" class="tap inline-flex items-center underline underline-offset-2">Other website, detected</x-store.link>
                <x-store.link href="#main" :external="true" class="underline underline-offset-2">Forced new tab</x-store.link>
                <x-store.link href="#main" :external="true" :mark="false" class="underline underline-offset-2">New tab without mark</x-store.link>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <x-store.link href="{{ $samples }}sample.pdf" :download="true" :file-size="1258291" class="tap inline-flex items-center underline underline-offset-2">Download the brochure</x-store.link>
                <x-store.link href="{{ $samples }}sample.pdf" download="brochure.pdf" file-size="1.2 MB" class="tap inline-flex items-center underline underline-offset-2">Named download, text size</x-store.link>
                <x-store.link href="{{ $samples }}price-list.csv" :download="true" file-type="" class="tap inline-flex items-center underline underline-offset-2">Download without details</x-store.link>
                <x-store.link href="{{ $samples }}very-long-file-name-of-the-installation-instructions-for-pleated-blinds.pdf" :download="true" :file-size="2048000" class="tap inline-flex items-center underline underline-offset-2">Download the installation instructions with a very long link text that wraps</x-store.link>
            </div>
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <x-store.link href="#main" icon="arrow-left" class="tap inline-flex items-center underline underline-offset-2">Leading icon</x-store.link>
                <x-store.link href="#main" icon="arrow-right" icon-position="end" class="tap inline-flex items-center underline underline-offset-2">Trailing icon</x-store.link>
                <x-store.link href="https://www.example.org/" icon="globe-alt" class="tap inline-flex items-center underline underline-offset-2">Icon and external</x-store.link>
                <x-store.link href="#main" aria-disabled="true" tabindex="-1" class="tap inline-flex items-center text-text-subtle underline underline-offset-2">Disabled link</x-store.link>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-divider">
        <h3 id="sg-divider" class="heading-card">Divider</h3>
        <p class="max-w-prose text-sm text-text-body">A horizontal hr, a labelled separator or a vertical separator, in four spacings. A decorative rule is hidden from assistive technology.</p>
        <div class="specimens max-w-xl">
            <div><p>Above</p><x-store.divider spacing="none" /><p>Below, no spacing</p></div>
            <div><p>Above</p><x-store.divider spacing="sm" /><p>Below, small spacing</p></div>
            <div><p>Above</p><x-store.divider /><p>Below, medium spacing</p></div>
            <div><p>Above</p><x-store.divider spacing="lg" :strong="true" /><p>Below, large spacing, strong line</p></div>
            <x-store.divider label="or" />
            <x-store.divider label="A long divider label that stays on one line and shrinks the rules" />
            <div><p>Decorative rule</p><x-store.divider :decorative="true" /><p>Hidden from assistive technology</p></div>
            <div class="flex min-h-10 flex-wrap items-center"><span>One</span><x-store.divider orientation="vertical" /><span>Two</span><x-store.divider orientation="vertical" spacing="lg" :strong="true" /><span>Three</span><x-store.divider orientation="vertical" :decorative="true" spacing="sm" /><span>Four</span></div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-counter-badge">
        <h3 id="sg-counter-badge" class="heading-card">Counter badge</h3>
        <p class="max-w-prose text-sm text-text-body">A count on an icon or a menu item. Above the maximum it reads 99+, at zero it hides (hideZero), the dot variant shows no number, and the spoken name comes from the language files. The live prop makes it a status region.</p>
        <div class="specimens">
            <div class="flex flex-wrap items-center gap-6">
                <x-store.counter-badge :count="3" />
                <x-store.counter-badge :count="99" />
                <x-store.counter-badge :count="120" />
                <x-store.counter-badge :count="1250" :max="999" tone="primary" />
                <x-store.counter-badge :count="7" tone="neutral" />
                <x-store.counter-badge :count="0" :hide-zero="false" tone="neutral" />
                <x-store.counter-badge :dot="true" />
                <x-store.counter-badge :count="0" :live="true" />
                <x-store.counter-badge :count="4" label="4 items in your cart" />
            </div>
            <div class="flex flex-wrap items-center gap-8">
                <span class="relative inline-flex"><x-store.icon-button icon="bell" label="Notifications" /><x-store.counter-badge :count="5" position="top-end" /></span>
                <span class="relative inline-flex"><x-store.icon-button icon="shopping-bag" label="Cart" /><x-store.counter-badge :count="120" position="top-start" tone="primary" /></span>
                <span class="relative inline-flex"><x-store.icon-button icon="heart" label="Favourites" /><x-store.counter-badge :dot="true" position="bottom-end" /></span>
                <span class="relative inline-flex"><x-store.icon-button icon="envelope" label="Messages" /><x-store.counter-badge :count="2" position="bottom-start" tone="neutral" :live="true" /></span>
            </div>
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-carousel">
        <h3 id="sg-carousel" class="heading-card">Carousel</h3>
        <p class="max-w-prose text-sm text-text-body">Native scroll-snap slides with previous and next buttons, dots, arrow keys, Home and End. Swiping is the browser's own scroll. Automatic advance stops on hover and focus, can be paused, and is off for reduced motion. Gallery stays the product picture strip.</p>
        <div class="specimens max-w-2xl">
            <x-store.carousel label="Rooms" :slides="$pictures" />
            <x-store.carousel label="Offers, automatic" :slides="$pictures" :autoplay="true" :interval="5000" />
            <x-store.carousel label="Free content slides" :count="3">
                <div class="flex min-h-32 items-center justify-center border border-border bg-surface-muted p-6">First slide holds any content</div>
                <div class="flex min-h-32 items-center justify-center border border-border bg-surface-muted p-6">Second slide</div>
                <div class="flex min-h-32 items-center justify-center border border-border bg-surface-muted p-6">Third slide with longer text that wraps onto a second line on a narrow screen</div>
            </x-store.carousel>
            <x-store.carousel label="Single slide, no dots" :slides="[$pictures[0]]" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-lightbox">
        <h3 id="sg-lightbox" class="heading-card">Lightbox</h3>
        <p class="max-w-prose text-sm text-text-body">Thumbnails that open a full-screen viewer in a native dialog: previous and next, zoom toggle, counter, caption. Escape and the close button close it and focus returns to the thumbnail. The arrow keys, Home, End, plus and minus work inside it.</p>
        <div class="specimens max-w-xl">
            <x-store.lightbox :images="$pictures" label="Room pictures" />
            <x-store.lightbox :images="[$pictures[0]]" label="A single picture" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-audio-player">
        <h3 id="sg-audio-player" class="heading-card">Audio player</h3>
        <p class="max-w-prose text-sm text-text-body">A native audio element with custom controls: play and pause, seek, time, mute, volume, speed and a transcript. Without a script the browser's own controls remain. Loading, error and disabled states are shown below.</p>
        <div class="specimens max-w-2xl">
            <x-store.audio-player :src="$samples.'silence.wav'" title="Measuring guide" :transcript="$transcript" />
            <x-store.audio-player :src="$samples.'silence.wav'" title="Without transcript" />
            <div class="flex min-w-0 flex-col gap-title-desc" data-intentional-error>
                <p class="type-caption" lang="{{ str_replace('_', '-', app()->getLocale()) }}">{{ __('ds2_catalog.intentional_error') }}</p>
                <x-store.audio-player :src="$samples.'missing-audio.mp3'" title="A file that is not there (error state after play)" />
            </div>
            <x-store.audio-player :src="$samples.'silence.wav'" title="Disabled player" :disabled="true" />
            <x-store.audio-player :src="$samples.'silence.wav'" title="A very long title of an audio recording that has to wrap on a narrow screen without breaking the controls" :transcript="$transcript" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-video-block">
        <h3 id="sg-video-block" class="heading-card">Video block (captions, transcript, poster)</h3>
        <p class="max-w-prose text-sm text-text-body">The content block gains a poster, caption tracks (kind captions) and a transcript disclosure. A video kept on another site is still only linked.</p>
        <div class="specimens max-w-2xl">
            <div class="flex min-w-0 flex-col gap-title-desc" data-intentional-error>
                <p class="type-caption" lang="{{ str_replace('_', '-', app()->getLocale()) }}">{{ __('ds2_catalog.intentional_error') }}</p>
                <x-store.video-block :block="$videoFull" />
                <x-store.video-block :block="$videoPlain" />
            </div>
            <x-store.video-block :block="$videoLinked" />
        </div>
    </section>

    <section class="flex flex-col gap-6" aria-labelledby="sg-document-preview">
        <h3 id="sg-document-preview" class="heading-card">Document preview</h3>
        <p class="max-w-prose text-sm text-text-body">A document card with an icon by kind, name, type, size and pages. A PDF on this site can be previewed in a dialog (the file loads only then); other files and other hosts offer the download alone. An unavailable file shows why.</p>
        <div class="specimens max-w-2xl">
            <x-store.document-preview id="sg-doc-pdf" name="Product brochure" :url="$samples.'sample.pdf'" :size="1258291" :pages="12" />
            <x-store.document-preview id="sg-doc-sheet" name="Price list" :url="$samples.'price-list.csv'" :size="48000" />
            <x-store.document-preview id="sg-doc-other-host" name="Warranty terms on another host" url="https://www.example.org/warranty.pdf" size="320 KB" :pages="1" />
            <x-store.document-preview id="sg-doc-archive" name="Installation drawings" :url="$samples.'drawings.zip'" :size="5242880" />
            <x-store.document-preview id="sg-doc-gone" name="Withdrawn catalogue" :url="$samples.'catalogue.pdf'" :unavailable="true" />
            <x-store.document-preview id="sg-doc-long" name="A very long document name for the complete installation and maintenance instructions of every pleated blind model" :url="$samples.'sample.pdf'" :pages="48" />
        </div>
    </section>
</div>
