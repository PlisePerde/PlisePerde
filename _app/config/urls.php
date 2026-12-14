<?php

declare(strict_types=1);
use App\Http\Controllers\Store\CategoryListing;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\PostController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\ShortLinkController;

/*
| Technical URL constants (docs/01-rules/url-rules.md, docs/02-architecture/routing.md).
| Business values such as languages or the admin path live in the locales table and settings.
*/
return [

    // First path segments that never receive a trailing slash (YON-07, YON-08).
    'slashless_prefixes' => ['livewire', 'api', 'webhooks', 'up', '.well-known', 'review-photos'],

    // Pattern of a file extension on the last segment; 15 characters cover ".webmanifest" (YON-08).
    'extension_pattern' => '/\.[A-Za-z0-9]{1,15}$/',

    // Segments that legitimately contain upper-case letters anywhere and are never lower-cased (URL-20): ULID public ids
    // (Crockford Base32, 26 upper-case characters). Mailed tokens keep their case only behind a token page slug (TokenSegments).
    'case_sensitive_segments' => ['/^[0-9A-HJKMNP-TV-Z]{26}$/'],

    /*
    | http → https and www ↔ bare host: one 301 to the origin of `general.site_url`, folded into the same hop as every other
    | correction (URL-09, URL-49). Only a request for that site's host or its "www." twin is touched, so a local copy is never
    | redirected. Switch off only when the web server already does it and sends no X-Forwarded-Proto.
    */
    'canonical_origin_redirect' => filter_var(env('CANONICAL_ORIGIN_REDIRECT', true), FILTER_VALIDATE_BOOLEAN),

    // Longest slug an editor may choose or the title may produce (URL-34); the column allows 160 for seeded and imported rows.
    'slug_max_length' => 80,

    // Longest request path the content resolver looks at; anything longer is a 404 without a database read (the redirect column is this wide).
    'max_path_length' => 512,

    // The one fixed segment in front of a brand's address (`/marka/fenetre/`, `/en/brand/fenetre/`); the live site already used it (ADR-0777).
    'brand_segments' => ['tr' => 'marka', 'en' => 'brand', 'de' => 'marke', 'nl' => 'merken', 'fr' => 'marques'],

    // The one fixed segment in front of a blog category's address (`/kategori/genel/`, `/en/category/general/`); the slug is the language's own word (ADR-0803, URL-73).
    'blog_category_segments' => ['tr' => 'kategori', 'en' => 'category', 'de' => 'kategorie', 'nl' => 'categorie', 'fr' => 'categorie'],

    // The blog feed of a language: this file name after the language prefix (`/feed.xml`, `/en/feed.xml`); a technical file, so no trailing slash (ADR-0803).
    'blog_feed_path' => '/feed.xml',

    // Fixed first segment of the address a workshop sheet's QR code carries: /atolye/{public_id}/ (URL-70).
    'workshop_job_segment' => 'atolye',

    // Redirect code of a short campaign link: temporary, because a campaign ends (Q-104, ADR-0161).
    'short_link_status' => 302,

    // How many shop days the daily click list of a short link shows (BY-04).
    'short_link_stats_days' => 30,

    // Slug target column => the class that shows that content type (docs/02-architecture/routing.md §2.2). A new type is one line here.
    'content_types' => [
        'product_id' => ProductController::class,
        'category_id' => CategoryListing::class,
        'page_id' => PageController::class,
        'post_id' => PostController::class,
        'short_link_target' => ShortLinkController::class,
    ],

    // First segments served by the framework or assets; never usable as content slugs (URL-23).
    'technical_segments' => ['.well-known', 'build', 'fonts', 'storage', 'livewire', 'media', 'sitemaps', 'feed', 'api', 'webhooks', 'up', 'review-photos', 'offline'],

    // Route names of technical endpoints that answer with `X-Robots-Tag: noindex` (url-rules.md §11). The sitemaps, robots.txt and
    // the product feed are left out, and so are the Markdown mirrors, which crawlers are meant to read (AI-10).
    'noindex_routes' => [
        'llms', 'llms.*', 'ai.txt', 'humans.txt', 'ads.txt', 'security.txt', 'tdmrep', 'indexnow.key', 'pwa.manifest', 'pwa.manifest.locale',
        'pwa.worker', 'pwa.offline', 'pwa.offline.locale', 'csp.report', 'rum.store', 'webhooks.*',
    ],

    // File names (without extension) of generated technical files (URL-23).
    'technical_filenames' => ['sitemap', 'robots', 'llms', 'llms-full', 'manifest', 'sw', 'favicon'],

    // Customer panel slugs of the main language: the single definition the panel provider, its pages and robots.txt read; all are reserved (URL-23).
    'customer_panel' => [
        'account' => 'hesabim',
        'orders' => 'siparisler',
        'invoices' => 'faturalar',
        'returns' => 'iadeler',
        'service_requests' => 'servis-taleplerim',
        'login' => 'giris',
        'register' => 'kayit-ol',
        'password_request' => 'sifremi-unuttum',
        'password_reset' => 'sifre-sifirla',
        'email_verification' => 'eposta-dogrula',
        'sign_out' => 'cikis',
        'profile' => 'profil',
        'security' => 'guvenlik',
        'addresses' => 'adresler',
        'personal_data' => 'kisisel-verilerim',
        'appointments' => 'randevular',
        'reviews' => 'degerlendirmeler',
        'stock_alerts' => 'stok-bildirimleri',
        'windows' => 'pencerelerim',
    ],

    // Technical fallback when the admin path setting cannot be read (docs/06-panels/blueprints/admin-dashboard.md §7).
    'default_admin_path' => 'admin',

    // Names that stay reserved whatever the admin path is: the default, and the names attackers and old bookmarks expect (URL-25, Q-26).
    // Paths the shop used before are remembered in the slug table (FormerAdminPaths) and stay reserved as well.
    'always_reserved' => ['admin', 'wp-admin', 'administrator'],

    /*
    | The customer panel addresses in every other language (docs/01-rules/url-rules.md §4.2, ADR-0754): the keys of `customer_panel`,
    | which holds the unprefixed main language. Each is served behind its language code (/en/sign-in/) and reserved as a content slug.
    */
    'panel_pages' => [
        'account' => ['en' => 'my-account', 'de' => 'mein-konto', 'fr' => 'mon-compte', 'nl' => 'mijn-account'],
        'orders' => ['en' => 'orders', 'de' => 'bestellungen', 'fr' => 'commandes', 'nl' => 'bestellingen'],
        'profile' => ['en' => 'profile', 'de' => 'profil', 'fr' => 'profil', 'nl' => 'profiel'],
        'security' => ['en' => 'security', 'de' => 'sicherheit', 'fr' => 'securite', 'nl' => 'beveiliging'],
        'addresses' => ['en' => 'addresses', 'de' => 'adressen', 'fr' => 'adresses', 'nl' => 'adressen'],
        'returns' => ['en' => 'returns', 'de' => 'retouren', 'fr' => 'retours', 'nl' => 'retouren'],
        'invoices' => ['en' => 'invoices', 'de' => 'rechnungen', 'fr' => 'factures', 'nl' => 'facturen'],
        'appointments' => ['en' => 'appointments', 'de' => 'termine', 'fr' => 'rendez-vous', 'nl' => 'afspraken'],
        'service_requests' => ['en' => 'service-requests', 'de' => 'serviceanfragen', 'fr' => 'demandes-sav', 'nl' => 'serviceaanvragen'],
        'reviews' => ['en' => 'reviews', 'de' => 'bewertungen', 'fr' => 'avis', 'nl' => 'beoordelingen'],
        'stock_alerts' => ['en' => 'stock-alerts', 'de' => 'verfuegbarkeitsbenachrichtigungen', 'fr' => 'alertes-stock', 'nl' => 'voorraadmeldingen'],
        'windows' => ['en' => 'my-windows', 'de' => 'meine-fenster', 'fr' => 'mes-fenetres', 'nl' => 'mijn-ramen'],
        'personal_data' => ['en' => 'my-data', 'de' => 'meine-daten', 'fr' => 'mes-donnees', 'nl' => 'mijn-gegevens'],
        'login' => ['en' => 'sign-in', 'de' => 'anmelden', 'fr' => 'connexion', 'nl' => 'inloggen'],
        'register' => ['en' => 'sign-up', 'de' => 'registrieren', 'fr' => 'inscription', 'nl' => 'registreren'],
        'email_verification' => ['en' => 'verify-email', 'de' => 'e-mail-bestaetigen', 'fr' => 'verifier-email', 'nl' => 'e-mail-bevestigen'],
        'password_request' => ['en' => 'forgot-password', 'de' => 'passwort-vergessen', 'fr' => 'mot-de-passe-oublie', 'nl' => 'wachtwoord-vergeten'],
        'password_reset' => ['en' => 'reset-password', 'de' => 'passwort-zuruecksetzen', 'fr' => 'reinitialiser-mot-de-passe', 'nl' => 'wachtwoord-herstellen'],
        'sign_out' => ['en' => 'sign-out', 'de' => 'abmelden', 'fr' => 'deconnexion', 'nl' => 'uitloggen'],
    ],

    /*
    | Names of the CMS content pages (docs/05-storefront/page-map.md §3, the content seeder). Only a CMS page may take them; a product,
    | a category or a blog post never can.
    */
    'content_pages' => [
        'hakkimizda', 'about-us', 'ueber-uns', 'a-propos', 'over-ons', 'sss', 'faq', 'haeufige-fragen', 'questions-frequentes', 'veelgestelde-vragen', 'sikca-sorulan-sorular', 'frequently-asked-questions', 'haeufig-gestellte-fragen', 'foire-aux-questions', 'vaak-gestelde-vragen',
        'olcu-rehberi', 'measuring-guide', 'messanleitung', 'guide-de-mesure', 'meetgids',
        'kumas-numuneleri', 'fabric-samples', 'stoffmuster', 'echantillons-de-tissu', 'stofstalen',
        'hangi-plise-bana-uygun', 'which-blind-suits-me', 'welches-plissee-passt', 'quel-store-choisir', 'welk-gordijn-past',
        'montaj-rehberi', 'installation-guide', 'montageanleitung', 'guide-de-pose', 'montagehandleiding', 'yardim-merkezi', 'help-centre', 'hilfe', 'aide', 'hulp', 'garanti-kosullari', 'warranty-terms', 'garantiebedingungen', 'conditions-de-garantie', 'garantievoorwaarden', 'cocuk-guvenligi', 'child-safety', 'kindersicherheit', 'securite-des-enfants', 'kindveiligheid', 'erisilebilirlik', 'accessibility', 'barrierefreiheit', 'accessibilite', 'toegankelijkheid',
        'plise-honeycomb-duet-karsilastirma', 'pleated-honeycomb-duette-comparison', 'plissee-wabenplissee-duo-vergleich',
        'comparatif-plisse-nid-d-abeille-duo', 'vergelijking-plisse-honingraat-duo',
    ],

    /*
    | System page names no other configuration defines. Storefront pages (config/store_pages.php), mailed token pages
    | (config/token_pages.php), newsletter and data download links, legal pages with their former names (config/legal.php) and the
    | panel pages above are reserved from their own definitions by ReservedNames (S5-095, ADR 0175). These are earlier names of
    | the same screens, kept so no content can take an address a visitor may still type.
    */
    'system_pages' => ['login', 'register', 'my-personal-data', 'my-reviews', 'track-order'],

];
