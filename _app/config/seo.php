<?php

declare(strict_types=1);

return [
    // schema.org type of the shop's LocalBusiness node; a brand in another sector changes it here (schema.org names, never translated).
    'local_business_type' => 'HomeGoodsStore',
    // The blog categories whose posts are instructions (measuring, mounting): their numbered steps are also written as a HowTo node (ADR-0851). Turkish slugs of the category pages.
    'how_to_blog_category_slugs' => ['olcu-ve-montaj'],
    // The LocalBusiness subtypes the settings page offers (schema.org names).
    'local_business_types' => ['LocalBusiness', 'Store', 'HomeGoodsStore', 'FurnitureStore', 'HomeAndConstructionBusiness', 'ProfessionalService', 'GeneralContractor'],

    /*
    | Title templates of the page types whose default differs from `seo.title_template` (seo.md §2.1); the admin setting
    | `seo.page_type_title_templates` overrides them. Variables: {title}, {brand}, {slogan}, {page_label}, {n}, {year} (the shop's calendar year, ADR-0840).
    */
    // The page types that may carry a title template of their own, and the variables a template may use.
    'title_page_types' => ['home', 'paged', 'product', 'category', 'page', 'blog', 'blog-post'],
    'title_variables' => ['{title}', '{brand}', '{slogan}', '{page_label}', '{n}', '{year}'],

    // Every part of a title is set apart with the pipe, in every language (ADR-0848, App\Services\Seo\TitleSeparator).
    'title_templates' => [
        'home' => '{brand} | {slogan}',
        'paged' => '{title} | {page_label} {n} | {brand}',
    ],

    // The generated shop-wide share picture (used while `seo.default_og_image` is empty): 1200x630 is the size link previews expect.
    'share_image' => ['width' => 1200, 'height' => 630, 'folder' => 'seo', 'logo_width_percent' => 70, 'logo_height_percent' => 50, 'name_width_percent' => 80],

    /*
    | Sitemap files (SR-19): the most addresses in one file, with a safety margin under the protocol limit of 50,000; a type with more rows
    | continues in numbered files (`/sitemap-products-2.xml`) listed by the index.
    */
    'sitemap' => [
        // Worst case about 3 KB per address (hreflang set and 10 images): 15,000 addresses stay under the 50 MB limit too.
        'max_urls' => 15000,
        // The protocol's 50 MB limit per file (uncompressed); a larger file is reported.
        'max_bytes' => 52_428_800,
        // Most images listed under one address (SR-18).
        'max_images_per_url' => 10,
        // Most pictures the picture sitemap lists under one address (Google's own limit is 1,000).
        'max_pictures_per_url' => 1000,
    ],

    /*
    | Hand check before go-live (structured-data.md, T-2.15.09): `seo:rich-results-samples` lists the first address of every sitemap type
    | with the schema types it must carry and the two checkers to paste it into. A staging or live address is checked there by hand,
    | because the checkers need Google's and schema.org's own sites.
    */
    'rich_results' => [
        'test_url' => 'https://search.google.com/test/rich-results?url=',
        'validator_url' => 'https://validator.schema.org/#url=',
        'expected' => [
            'pages' => ['Organization', 'WebSite', 'BreadcrumbList'],
            'categories' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
            'products' => ['Product', 'Offer', 'BreadcrumbList'],
            'blog' => ['BlogPosting', 'BreadcrumbList'],
            'systems' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
            'comparisons' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
            'service-regions' => ['Service', 'AdministrativeArea', 'BreadcrumbList'],
            'usage-areas' => ['Service', 'ItemList', 'BreadcrumbList'],
            'services' => ['Service', 'ItemList', 'BreadcrumbList'],
            'brands' => ['Brand', 'ItemList', 'BreadcrumbList'],
            'montages' => ['WebPage', 'ItemList', 'BreadcrumbList'],
            'catalogs' => ['CollectionPage', 'ItemList', 'BreadcrumbList'],
        ],
    ],

    /*
    | Fixed storefront pages that are indexable (page-map "İ"): they get a canonical, hreflang and a place in the `pages` sitemap.
    */
    'indexable_store_pages' => ['blog', 'appointment.request', 'site-map', 'version.history', 'favorites', 'compare'],

    // The read-only catalogue API (spec 060): items per cursor page and how long an answer may be cached.
    'public_api' => [
        'per_page' => 50,
        'max_age_seconds' => 300,
    ],

    // Most categories or guides linked from a blog post or a product (CRW-24).
    'related_links' => 4,

    // Fixed storefront pages that have a Markdown mirror (store_pages.php keys; ai-llm.md AI-01): the indexable ones, the contact page
    // and the site map page. `list_limit` is the most entries one mirror lists (blog posts).
    'mirror' => [
        'store_pages' => ['blog', 'contact', 'appointment.request', 'site-map'],
        'list_limit' => 500,

        // Fixed storefront pages (store_pages.php keys) that deliberately have no `.md` of their own, each with the reason. A new page
        // key is in neither this list, `store_pages` nor `utility_pages` until someone decides; EveryPublicPageHasMirrorTest fails then
        // (ai-llm.md AI-33, ADR-0788).
        'exempt_pages' => [
            'blog.author' => 'mirrored per author at /yazar/{publicId}.md (AuthorMirror), not as one fixed address',
            'order.thanks' => 'needs the order token and shows one customer\'s order',
            'card.payment' => 'needs a payment session and shows one customer\'s order',
            'review.form' => 'needs a signed review token',
            'store.reviews' => 'a content page (Page), mirrored through the content mirror',
        ],

        // Public helper pages with no personal data, mirrored for agents (ai-llm.md AI-04): id (the key of lang/*/mirror_utility.php) =>
        // the `store_pages.php` key, or the customer panel route suffix; `noindex` answers the mirror with `X-Robots-Tag: noindex`.
        // A `noindex` page is never in a sitemap or an llms file; the indexable ones are listed by `indexable_store_pages` or a legal
        // group's `sitemap_routes` (ADR-0838).
        'utility_pages' => [
            'cart' => ['page' => 'cart', 'noindex' => true],
            'checkout' => ['page' => 'checkout', 'noindex' => true],
            'compare' => ['page' => 'compare', 'noindex' => false],
            'favorites' => ['page' => 'favorites', 'noindex' => false],
            'search' => ['page' => 'search', 'noindex' => true],
            'order_lookup' => ['page' => 'order.lookup', 'noindex' => true],
            'privacy_request' => ['page' => 'privacy.request', 'noindex' => false],
            'review_access' => ['page' => 'review.access', 'noindex' => true],
            'cookie_preferences' => ['page' => 'cookie.preferences', 'noindex' => false],
            'version_history' => ['page' => 'version.history', 'noindex' => false],
            'auth_login' => ['panel' => 'auth.login', 'noindex' => true],
            'auth_register' => ['panel' => 'auth.register', 'noindex' => true],
            'auth_password_reset_request' => ['panel' => 'auth.password-reset.request', 'noindex' => true],
        ],
    ],

    /*
    | Server cache of the generated technical files: how long a copy lives at most, and the `Retry-After` of the 503 answered
    | when a file can neither be built nor served from an earlier copy.
    */
    'documents' => [
        'ttl_seconds' => 3600,
        'retry_after_seconds' => 600,
    ],

    // Share of all crawled URLs (percent) that filter URLs may take before the faceted-navigation approach is reviewed (CRW-23, Q-74).
    'facet_crawl_alert_percent' => 30,

    /*
    | /.well-known/security.txt (SR-30): days from now until its `Expires` line (RFC 9116 asks for less than a year).
    */
    'security_txt' => [
        'expires_days' => 180,
    ],

    /*
    | Desktop search result title (SEO-08): Google cuts a title by width, not by characters. The font size is the result's title size
    | and the limit is the width the panel warns above; both feed `SerpTitleWidth`.
    */
    'serp' => [
        'title_font_px' => 20,
        'title_max_pixels' => 580,
        // Google's desktop snippet cuts near 985 px (Screaming Frog, 15.12.2026); 14 px Arial measures a little wider than its
        // estimate, and the limit keeps a margin below the cut (SEO-11a).
        'description_font_px' => 14,
        'description_max_pixels' => 980,
    ],

    /*
    | Staging and preview copies must never be indexed: with this switch on, robots.txt blocks every crawler and lists no
    | sitemap (sitemap-robots.md). It is an infrastructure value, so it comes from the environment only.
    */
    'block_all_crawlers' => (bool) env('SEO_BLOCK_ALL_CRAWLERS', false),

    // Only these environments may be crawled (SR-15); `testing` is listed so the tests check the production output.
    'crawlable_environments' => ['production', 'testing'],

    // Technical path prefixes crawlers are kept out of besides the private pages (sitemap-robots.md §2).
    'robots_disallow_prefixes' => ['/api/'],

    /*
    | security.txt (SR-30): the languages a report may be written in.
    */
    'security_txt_languages' => ['tr', 'en'],

    /*
    | Storefront 404 logging (SEO-45): the most distinct paths written per minute, and the path parts that are never written.
    */
    'not_found_log_max_per_minute' => 120,

    // Days a 404 counter is kept after its path was last seen or resolved (data-retention.md); the daily `seo:prune-not-found` deletes the rest.
    'not_found_retention_days' => 90,

    'not_found_ignored_prefixes' => ['/build/', '/storage/', '/livewire', '/webhooks/', '/csp-report', '/favorites/', '/feed/', '/_', '/.well-known/'],

    'not_found_ignored_patterns' => ['/\.(php|asp|aspx|jsp|env|git|sql|xml|txt|ico|png|jpe?g|gif|webp|svg|css|js|map|woff2?)$/i', '/wp-(admin|login|content|includes)|xmlrpc|phpmyadmin/i'],

    'bot_user_agent_pattern' => '/bot|crawl|spider|slurp|bing|yandex|duckduck|baidu|facebookexternalhit|petalbot|semrush|ahrefs|gptbot|claude|perplexity|bytespider|ccbot|amazonbot|diffbot/i',

    /*
    | IndexNow (SR-20…SR-24). The key is an infrastructure secret and comes from the environment only (SET-04).
    */
    'indexnow' => [
        'key' => env('INDEXNOW_KEY', ''),
        'endpoint' => 'https://api.indexnow.org/indexnow',
        'batch_seconds' => 300,
        // Minutes a worker keeps a batch claimed before another worker may take it over.
        'lease_minutes' => 5,
        'max_urls' => 10000,
        'failure_rows' => 50,
        'max_attempts' => 5,
        'timeout_seconds' => 15,
        // Status recorded for a call that never got an answer (timeout, DNS, TLS); 5xx, so the batch is retried.
        'transport_error_status' => 599,
    ],
];
