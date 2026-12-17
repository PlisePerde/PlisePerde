<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Corporate section components
|--------------------------------------------------------------------------
|
| Address templates for the map and share links of the corporate components. They are plain links: no map library, no embed and
| no third-party script is ever loaded.
|
*/

return [
    'map_links' => [
        'google' => 'https://www.google.com/maps/search/?api=1&query={latitude},{longitude}',
        'google_directions' => 'https://www.google.com/maps/dir/?api=1&destination={latitude},{longitude}',
        'apple' => 'https://maps.apple.com/?ll={latitude},{longitude}&q={name}',
        'osm' => 'https://www.openstreetmap.org/?mlat={latitude}&mlon={longitude}#map=17/{latitude}/{longitude}',
    ],

    'share_links' => [
        'facebook' => ['url' => 'https://www.facebook.com/sharer/sharer.php?u={url}', 'icon' => null],
        'x' => ['url' => 'https://x.com/intent/post?url={url}&text={title}', 'icon' => null],
        'linkedin' => ['url' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}', 'icon' => null],
        'pinterest' => ['url' => 'https://www.pinterest.com/pin/create/button/?url={url}&description={title}', 'icon' => null],
        'whatsapp' => ['url' => 'https://api.whatsapp.com/send?text={title}%20{url}', 'icon' => 'chat-bubble-left-right'],
        'email' => ['url' => 'mailto:?subject={title}&body={url}', 'icon' => 'envelope'],
    ],

    // Brand names are written the same in every language, so they are data and not translations.
    'network_names' => [
        'instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'x' => 'X', 'linkedin' => 'LinkedIn',
        'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'whatsapp' => 'WhatsApp',
    ],

    'map_provider_names' => ['google' => 'Google Maps', 'apple' => 'Apple Maps', 'osm' => 'OpenStreetMap'],

    'count_up_milliseconds' => 1200,

    // The zones (panel: Bölgeler, by key) whose countries the dealership page lists as places a dealer may apply from (spec 098 §5).
    'dealer_zones' => ['tr', 'eu'],
];
