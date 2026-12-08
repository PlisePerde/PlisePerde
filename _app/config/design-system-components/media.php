<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Design system registry: media components
|--------------------------------------------------------------------------
|
| Same entry shape as config/design-system.php, for the footnote, blockquote, carousel, lightbox, audio and document components.
|
*/

return [
    'audio-player' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['group', 'audio element', 'play button', 'seek bar', 'time', 'mute and volume', 'speed button', 'transcript'],
        'use_when' => 'Spoken guides and explanations, with a transcript for people who cannot listen.',
        'avoid_when' => 'Background music or sound effects, and video (use video-block).',
        'a11y' => 'Native audio underneath; buttons change their name with state, the seek bar exposes a spoken time, a polite status announces loading, an error is an alert. The transcript is a native disclosure. Without a script the browser controls stay.',
        'related' => ['video-block', 'helper-text', 'slider'],
    ],
    'blockquote' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['figure', 'blockquote', 'figcaption', 'author', 'source link'],
        'use_when' => 'A quotation with its author or source: a customer review, a press line or an expert remark. Variants plain, pull and boxed.',
        'avoid_when' => 'Short highlighted facts or promotions (use a badge or content block) and text that is not a quotation.',
        'a11y' => 'Semantic figure, blockquote and figcaption; the cite attribute carries the source address; the source link keeps the shared focus ring and the new-tab note when it leaves the site.',
        'related' => ['link', 'helper-text', 'content-blocks'],
    ],
    'carousel' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['section', 'slide strip', 'slides', 'previous and next buttons', 'dots', 'pause button'],
        'use_when' => 'A generic strip of slides: offers, testimonials, pictures. Uses native scroll-snap, so swipe and trackpad scroll work without a script.',
        'avoid_when' => 'The product picture strip (use gallery), a few items that fit side by side (use a grid) or content the visitor must not miss.',
        'a11y' => 'Section with aria-roledescription carousel, each slide a labelled group, arrow keys and Home and End, dots as buttons with aria-current. Automatic advance is off for reduced motion, stops on hover and focus, has a pause button and live is off while it runs.',
        'related' => ['gallery', 'slider', 'tabs'],
    ],
    'counter-badge' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Feedback',
        'anatomy' => ['badge', 'number', 'spoken name'],
        'use_when' => 'The count of unread or pending things on an icon or menu item. Shows 99+ above the maximum, hides at zero, can be a dot.',
        'avoid_when' => 'Status words (use badge or tag) or prices and quantities in content.',
        'a11y' => 'The visible number is hidden from assistive technology and replaced by a spoken name from the language files with plural forms. live makes it a status region for counts that change.',
        'related' => ['badge', 'icon-button', 'tab-bar'],
    ],
    'divider' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Layout',
        'anatomy' => ['line', 'optional label'],
        'use_when' => 'A rule between parts of a page or between inline items. Horizontal, vertical, with a label, in four spacings.',
        'avoid_when' => 'Separating cards in a grid (the grid draws its own lines) or purely spacing blocks (use gap).',
        'a11y' => 'Plain hr when horizontal and unlabelled; otherwise role separator with orientation and the label as its name. decorative removes it from the accessibility tree.',
        'related' => ['section-heading', 'grid'],
    ],
    'document-preview' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['card', 'kind icon', 'name', 'facts', 'preview button', 'download button', 'preview dialog'],
        'use_when' => 'A document offered on a page: brochure, price list, warranty. Previews a PDF of this site in a dialog; any other file only downloads.',
        'avoid_when' => 'A plain link to a page (use link) or a list of many files (use list-row with link download).',
        'a11y' => 'Names and facts are read with each button; the preview opens a native dialog and the file loads only then; an unavailable file shows a danger status and no buttons; cross-site files never load inside the page.',
        'related' => ['download-block', 'link', 'dialog'],
    ],
    'footnote' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['superscript mark', 'link to note'],
        'use_when' => 'The numbered mark of a footnote inside running text. Pairs with footnote-list.',
        'avoid_when' => 'Explanations the reader needs at once (write them in the text) or links to other pages.',
        'a11y' => 'Link with role doc-noteref and an accessible name such as "Footnote 2"; the mark target is the note id. The group prop keeps ids unique on one page.',
        'related' => ['footnote-list', 'link'],
    ],
    'footnote-list' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['section', 'ordered list', 'note text', 'back link'],
        'use_when' => 'The notes of one text, each with a link back to its mark. Renders nothing when the list is empty.',
        'avoid_when' => 'Sources shown as a list of links (use structured-list) or a single legal remark (use helper-text).',
        'a11y' => 'Section with role doc-endnotes and a label, items with doc-endnote, back link with doc-backlink and a name that includes the note number, 44px target.',
        'related' => ['footnote', 'helper-text'],
    ],
    'helper-text' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['text'],
        'use_when' => 'Small print: a field hint, a figure caption or legal text, in a size and a tone from the scale. The single component for small print.',
        'avoid_when' => 'Body copy, headings or a message the visitor must act on (use alert).',
        'a11y' => 'Tone is never the only cue: danger and success carry text. live adds role status, or role alert in the danger tone, so a message that appears later is announced.',
        'related' => ['alert', 'field', 'error-summary'],
    ],
    'lightbox' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['thumbnails', 'dialog', 'picture', 'counter', 'zoom button', 'previous and next buttons', 'caption', 'close button'],
        'use_when' => 'Thumbnails that enlarge into a full-screen viewer: room photos, reference work, fabric details.',
        'avoid_when' => 'The product page picture strip with its own zoom (use gallery) or a single decorative image.',
        'a11y' => 'Native modal dialog: focus is trapped, Escape closes and focus returns to the thumbnail. The counter is a polite live region, the arrow keys, Home, End, plus and minus work, and every button is 44px with a name.',
        'related' => ['gallery', 'dialog', 'responsive-image'],
    ],
    'link' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Navigation',
        'anatomy' => ['anchor', 'text', 'optional icon', 'file details', 'new-tab mark'],
        'use_when' => 'Every link of the storefront: it prefetches internal pages, marks other websites, and now forces a new tab (external), marks a file download with its type and size (download) and draws a leading or trailing icon (icon).',
        'avoid_when' => 'Actions that change something (use button) or whole cards (the card is the link).',
        'a11y' => 'The new-tab mark has a spoken note, a download shows its file type and size in text, an icon is decorative, and a disabled link uses aria-disabled with tabindex -1.',
        'related' => ['button', 'icon-button', 'download-block'],
    ],
    'video-block' => [
        'status' => 'stable',
        'since' => '1.5.0',
        'category' => 'Content',
        'anatomy' => ['figure', 'title', 'video', 'caption tracks', 'description', 'transcript'],
        'use_when' => 'A video content block: a file with optional poster, caption tracks and a transcript; another site is only linked.',
        'avoid_when' => 'Spoken-only content (use audio-player) or looping decoration.',
        'a11y' => 'Caption tracks use kind captions with a language and label, the first is the default; the transcript is a native disclosure; a linked video says it opens in a new tab.',
        'related' => ['audio-player', 'download-block', 'content-blocks'],
    ],
];
