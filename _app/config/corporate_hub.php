<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| The corporate hub (spec 090, ADR 0784)
|--------------------------------------------------------------------------
| The members the hub lists as cards, in order. A member is one of: a corporate page (`corporate` => CorporatePageKey value), a single
| information page (`info` => InfoPageKey value), a legal document (`legal` => code in config/legal.php) or a store route (`route` => key in
| config/store_pages.php; its name and summary are the language strings `store.corporate.routes.{key}`). A member that is not published
| and ready in the language shown is never linked. The routes listed under `sitemap_routes` are in `sitemap-corporate.xml`; the corporate
| pages listed under `sitemap_pages` are in `sitemap-pages.xml` instead (user decision 17.12.2026, ADR-0827). Child Safety is a member of
| the policies group (`config/legal.php`), not of the hub.
*/

return [
    'members' => [
        ['corporate' => 'about'],
        ['corporate' => 'references'],
        ['corporate' => 'gallery'],
        ['corporate' => 'sustainability'],
        ['corporate' => 'dealership'],
        ['info' => 'faq'],
        ['info' => 'reviews'],
        ['legal' => 'warranty_policy'],
        ['corporate' => 'bank_accounts'],
        ['route' => 'contact'],
    ],

    'sitemap_routes' => ['contact'],

    'sitemap_pages' => ['gallery', 'dealership'],
];
