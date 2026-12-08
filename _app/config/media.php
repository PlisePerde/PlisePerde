<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Storefront media components
|--------------------------------------------------------------------------
|
| Timings, steps and file kinds of the carousel, lightbox, audio player and document preview, so no view carries them.
|
*/

return [
    // Time one slide stays when a carousel advances by itself.
    'carousel_interval_ms' => 6000,

    // Playback speeds the audio player cycles through, slowest first; 1 is the normal speed.
    'audio_rates' => [0.75, 1, 1.25, 1.5, 2],

    // Share of full volume the audio player's volume keys move by.
    'audio_volume_step' => 0.1,

    // Document kinds by file extension: the icon and the short label shown on the card.
    'file_types' => [
        'pdf' => ['extensions' => ['pdf'], 'icon' => 'document-text', 'previewable' => true],
        'document' => ['extensions' => ['doc', 'docx', 'odt', 'rtf', 'txt'], 'icon' => 'document', 'previewable' => false],
        'sheet' => ['extensions' => ['xls', 'xlsx', 'ods', 'csv'], 'icon' => 'table-cells', 'previewable' => false],
        'image' => ['extensions' => ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'], 'icon' => 'photo', 'previewable' => false],
        'archive' => ['extensions' => ['zip', 'rar', '7z'], 'icon' => 'archive-box', 'previewable' => false],
    ],

    'default_file_type' => ['icon' => 'document', 'previewable' => false],
];
