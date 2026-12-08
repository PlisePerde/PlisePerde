<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Language suggestion band (docs/02-architecture/multilingual.md section 9, CEV-36…CEV-40)
|--------------------------------------------------------------------------
| The band is decided in the browser so the cached page stays identical for every visitor.
*/

return [
    // localStorage key that remembers the visitor closed the band (strictly necessary preference; no cookie is set).
    'storage_key' => 'locale.suggestion',

    // User agents that never see the band: search engine and AI crawlers, link previews and audit tools (case-insensitive).
    'bot_pattern' => 'bot|crawl|spider|slurp|lighthouse|pagespeed|inspectiontool|facebookexternalhit|preview',
];
