<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Localized storefront pages (docs/01-rules/url-rules.md, docs/05-storefront/page-map.md)
|--------------------------------------------------------------------------
| key => slug per language. Turkish has no prefix; every other language is prefixed with its code.
| A route named "{key}" (Turkish) or "{key}.{locale}" is registered for each entry by routes/web.php.
| "private" => true hides the page from crawlers: robots.txt lists it in every active language (RobotsDisallowPaths).
| "suffix" is a path parameter appended after the slug (e.g. an order public id).
*/

$defaultLocale = 'tr';

$pages = [
    'cart' => ['private' => true, 'view' => 'store.cart', 'slugs' => ['tr' => 'sepet', 'en' => 'cart', 'de' => 'warenkorb', 'fr' => 'panier', 'nl' => 'winkelwagen']],
    'checkout' => ['private' => true, 'view' => 'store.checkout', 'slugs' => ['tr' => 'odeme', 'en' => 'checkout', 'de' => 'kasse', 'fr' => 'paiement', 'nl' => 'afrekenen']],
    'cookie.preferences' => ['view' => 'store.cookie-preferences', 'slugs' => ['tr' => 'cerez-tercihleri', 'en' => 'cookie-preferences', 'de' => 'cookie-einstellungen', 'fr' => 'preferences-cookies', 'nl' => 'cookie-voorkeuren']],
    'compare' => ['view' => 'store.compare', 'slugs' => ['tr' => 'urun-karsilastirma', 'en' => 'compare-products', 'de' => 'produktvergleich', 'fr' => 'comparer-produits', 'nl' => 'producten-vergelijken']],
    'favorites' => ['view' => 'store.favorites', 'slugs' => ['tr' => 'favoriler', 'en' => 'favorites', 'de' => 'favoriten', 'fr' => 'favoris', 'nl' => 'favorieten']],
    'appointment.request' => ['form' => ['view' => 'store.appointment', 'lang' => 'store.appointment'], 'slugs' => ['tr' => 'olcum-randevusu', 'en' => 'measurement-appointment', 'de' => 'aufmass-termin', 'fr' => 'rendez-vous-mesure', 'nl' => 'opmeetafspraak']],
    'dealer.application' => ['form' => ['view' => 'store.dealer-application', 'lang' => 'store.dealer'], 'slugs' => ['tr' => 'bayi-basvurusu', 'en' => 'dealer-application', 'de' => 'haendler-bewerbung', 'fr' => 'candidature-revendeur', 'nl' => 'dealeraanvraag']],
    'order.lookup' => ['private' => true, 'view' => 'store.order-lookup', 'slugs' => ['tr' => 'siparis-sorgula', 'en' => 'order-lookup', 'de' => 'bestellung-abfragen', 'fr' => 'suivre-commande', 'nl' => 'bestelling-opzoeken']],
    'search' => ['private' => true, 'controller' => 'search', 'slugs' => ['tr' => 'arama', 'en' => 'search', 'de' => 'suche', 'fr' => 'recherche', 'nl' => 'zoeken']],
    'blog.author' => ['controller' => 'blog.author', 'suffix' => '{publicId}', 'slugs' => ['tr' => 'yazar', 'en' => 'author', 'de' => 'autor', 'fr' => 'auteur', 'nl' => 'auteur']],
    'blog' => ['controller' => 'blog', 'slugs' => ['tr' => 'blog', 'en' => 'blog', 'de' => 'blog', 'fr' => 'blog', 'nl' => 'blog']],
    'privacy.request' => ['view' => 'store.privacy-request', 'slugs' => ['tr' => 'kisisel-veri-basvurusu', 'en' => 'personal-data-request', 'de' => 'datenschutzanfrage', 'fr' => 'demande-donnees-personnelles', 'nl' => 'verzoek-persoonsgegevens']],
    'order.thanks' => ['private' => true, 'controller' => 'order.thanks', 'suffix' => '{publicId}', 'slugs' => ['tr' => 'siparis', 'en' => 'order', 'de' => 'bestellung', 'fr' => 'commande', 'nl' => 'bestelling']],
    'card.payment' => ['private' => true, 'controller' => 'card.payment', 'suffix' => '{publicId}', 'slugs' => ['tr' => 'kart-odeme', 'en' => 'card-payment', 'de' => 'kartenzahlung', 'fr' => 'paiement-carte', 'nl' => 'kaartbetaling']],
    'contact' => ['controller' => 'contact', 'slugs' => ['tr' => 'iletisim', 'en' => 'contact', 'de' => 'kontakt', 'fr' => 'contact', 'nl' => 'contact']],
    'review.form' => ['private' => true, 'controller' => 'review.form', 'suffix' => '{publicId}', 'slugs' => ['tr' => 'degerlendir', 'en' => 'review', 'de' => 'bewertung', 'fr' => 'avis', 'nl' => 'beoordeling']],
    'store.reviews' => ['controller' => 'store-reviews', 'slugs' => ['tr' => 'plise-perde-kullanici-yorumlari', 'en' => 'customer-reviews', 'de' => 'kundenbewertungen', 'fr' => 'avis-clients', 'nl' => 'klantbeoordelingen']],
    'finder' => ['view' => 'store.finder', 'slugs' => ['tr' => 'hangi-plise-bana-uygun', 'en' => 'which-blind-suits-me', 'de' => 'welches-plissee-passt', 'fr' => 'quel-store-choisir', 'nl' => 'welk-gordijn-past']],
    'samples' => ['view' => 'store.samples', 'slugs' => ['tr' => 'kumas-numuneleri', 'en' => 'fabric-samples', 'de' => 'stoffmuster', 'fr' => 'echantillons-de-tissu', 'nl' => 'stofstalen']],
    'site-map' => ['controller' => 'site-map', 'slugs' => ['tr' => 'site-haritasi', 'en' => 'sitemap', 'de' => 'seitenverzeichnis', 'fr' => 'plan-du-site', 'nl' => 'sitemap']],
    'review.access' => ['private' => true, 'view' => 'store.review-access', 'slugs' => ['tr' => 'degerlendirme-yap', 'en' => 'write-review', 'de' => 'bewertung-abgeben', 'fr' => 'donner-avis', 'nl' => 'beoordeling-schrijven']],
];

return [
    // The language without a URL prefix; its routes carry the bare key. Must equal the default row of `locales` (StorePagesDefaultLocaleTest).
    'default_locale' => $defaultLocale,

    /*
    | Earlier names of storefront pages, per language: former slug => page key. Each answers with one 301 to the current address
    | (URL-29, url-rules.md "Sınır durumları"). Add an entry whenever a slug below changes after it went live.
    */
    'former_slugs' => [],

    // First segments of the non-default languages, used to route the language home pages without a database read. Derived from
    // the slug table below, so a language is added in one place (CEV-02); whether it is switched on comes from `locales`.
    'prefixed_locales' => array_values(array_diff(array_keys($pages['cart']['slugs']), [$defaultLocale])),

    'pages' => $pages,
];
