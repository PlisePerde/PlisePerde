<?php

declare(strict_types=1);

/**
 * The one Meta Graph API address and version every Meta integration (WhatsApp, Conversions API, Instagram feed) calls. A version
 * lives about two years, so changing it here moves all three; the other config files read this file directly.
 */
return [
    'graph_url' => 'https://graph.facebook.com',

    'graph_version' => 'v23.0',
];
