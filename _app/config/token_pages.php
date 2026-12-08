<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Mailed token and signed-link pages (docs/01-rules/url-rules.md URL-03, ADR-0147)
|--------------------------------------------------------------------------
| One slug per language: "/{slug}/{token}/" (Turkish) or "/{locale}/{slug}/{token}/". The slugs are system page slugs and
| are reserved like every other one (config/urls.php). The signed unsubscribe page takes no path token.
*/

return [
    'stock_confirm' => [
        'token' => true,
        'slugs' => ['tr' => 'stok-bildirimi-onayla', 'en' => 'confirm-stock-alert', 'de' => 'verfuegbarkeitsmeldung-bestaetigen', 'fr' => 'confirmer-alerte-stock', 'nl' => 'voorraadmelding-bevestigen'],
    ],
    'stock_cancel' => [
        'token' => true,
        'slugs' => ['tr' => 'stok-bildirimi-iptal', 'en' => 'cancel-stock-alert', 'de' => 'verfuegbarkeitsmeldung-abbrechen', 'fr' => 'annuler-alerte-stock', 'nl' => 'voorraadmelding-annuleren'],
    ],
    'cart_recover' => [
        'token' => true,
        'slugs' => ['tr' => 'sepet-geri-yukle', 'en' => 'recover-cart', 'de' => 'warenkorb-wiederherstellen', 'fr' => 'recuperer-panier', 'nl' => 'winkelwagen-herstellen'],
    ],
    'privacy_verify' => [
        'token' => true,
        'slugs' => ['tr' => 'kisisel-veri-dogrulama', 'en' => 'verify-data-request', 'de' => 'datenanfrage-bestaetigen', 'fr' => 'verifier-demande-donnees', 'nl' => 'gegevensverzoek-bevestigen'],
    ],
    'unsubscribe' => [
        'token' => false,
        'slugs' => ['tr' => 'abonelikten-cik', 'en' => 'unsubscribe', 'de' => 'newsletter-abbestellen', 'fr' => 'desabonnement', 'nl' => 'uitschrijven'],
    ],
];
