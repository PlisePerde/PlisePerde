<?php

declare(strict_types=1);

return [
    /** File served as /sw.js (PWA-33). The browser installs a new worker only when these bytes change (PWA-39). */
    'worker_source' => resource_path('sw.js'),

    /** Offline page path of the default language; another language is the same path behind its prefix. Routes and sw.js share it. */
    'offline_path' => '/offline/',

    /** Most pictures the worker keeps; the least recently used one goes first (caching-performance.md section 2). */
    'image_cache_max_entries' => 50,

    /** Page types whose address is private or one-time: the installed app offers no share button there (PWA-43). */
    'unshareable_page_types' => [
        'cart', 'checkout', 'order', 'order-lookup', 'recover-cart', 'review-access', 'review-form', 'unsubscribe',
        'newsletter-confirm', 'privacy-request-verified', 'error',
    ],

    /** Edge lengths in pixels of the square app icons the manifest lists (PWA-31). */
    'icon_sizes' => [192, 512],

    /** Edge length of the maskable icon; the artwork keeps inside the safe zone, the rest is filled with the theme colour. */
    'maskable_size' => 512,

    /** Corner radius of the plain install icons, in percent of their side; maskable icons stay square. */
    'corner_radius_percent' => 22,

    /** Share of the maskable icon that holds the artwork, in percent (W3C safe zone is a circle of 80 %). */
    'maskable_artwork_percent' => 80,

    /** Share of the fallback icon's edge that the white square takes while no brand picture is set, in percent. */
    'default_mark_percent' => 40,

    /** Launch pictures of the installed app on iPhone and iPad as portrait pixels (ADR-0766; research 3.4). */
    'splash_screens' => [
        [750, 1334], [828, 1792], [1125, 2436], [1170, 2532], [1179, 2556], [1206, 2622], [1242, 2688], [1260, 2736], [1284, 2778],
        [1290, 2796], [1320, 2868], [1398, 2034], [1878, 2670], [1488, 2266], [1512, 2316], [1536, 2048], [1620, 2160], [1640, 2360],
        [1668, 2224], [1668, 2388], [1668, 2420], [2048, 2732], [2064, 2752],
    ],

    /** Share of the shorter screen edge the icon takes on a launch picture, in percent. */
    'splash_icon_percent' => 28,

    /** Manifest `categories` (the W3C list of application categories). */
    'categories' => ['shopping'],

    /** Disk and folders under it for generated icons and the screenshots the shop uploads. */
    'disk' => 'public',
    'icon_folder' => 'pwa/icons',
    'screenshot_folder' => 'pwa/screenshots',
    'splash_folder' => 'pwa/splash',

    /** Most screenshots and the picture types the settings page accepts. */
    'max_screenshots' => 8,
    'screenshot_mimes' => ['image/png', 'image/jpeg', 'image/webp'],

    /** File name prefix of a screenshot and the manifest form factor it stands for: narrow-1.png, wide-1.png (PWA-31). */
    'screenshot_form_factors' => ['narrow' => 'narrow', 'wide' => 'wide'],
];
