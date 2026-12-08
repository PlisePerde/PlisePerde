<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Livewire temporary uploads (docs/10-operations/security-audit-new-screens-2026-11-26.md, Hardening 2)
|--------------------------------------------------------------------------
| Livewire merges this file over its own config one level deep, so `temporary_file_upload` is given complete.
|
| The upload endpoint is open to anonymous visitors (the review form), so the file type and the size are
| checked when the file arrives, not only when the form is sent (SafeUpload still checks the real MIME type at that point):
| - types: the extensions of config/uploads.php, plus csv/txt/xls (admin imports) and mp4/mov/webm (service videos). SVG and HTML
|   are not on the list on purpose.
| - size: the largest limit any field may ever have (the service video limit); each field applies its own smaller limit on top.
*/

$uploads = require __DIR__.'/uploads.php';

$types = implode(',', array_unique([...array_keys($uploads['extensions']), 'csv', 'txt', 'xls', 'mp4', 'mov', 'webm']));

return [
    // The thin bar on top while wire:navigate waits for a slow page (caching-performance.md section 3), in the brand colour.
    'navigate' => [
        'show_progress_bar' => true,
        'progress_bar_color' => (require __DIR__.'/store.php')['theme_color'],
    ],

    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:'.$uploads['default_max_video_kilobytes'], 'mimes:'.$types],
        'directory' => null,
        'middleware' => 'throttle:livewire-upload',
        // Only types that cannot run script when opened from the signed preview address (no SVG).
        'preview_mimes' => ['png', 'jpg', 'jpeg', 'webp', 'mp4', 'mov'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
