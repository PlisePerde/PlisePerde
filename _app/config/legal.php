<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Public legal pages (docs/08-legal/legal-pages.md YSL-01, docs/05-storefront/page-map.md §3)
|--------------------------------------------------------------------------
| document code => slug per language. A page exists only in a language that has a published, lawyer-approved version
| (YSL-05, YSL-09). The German, French and Dutch names are the terms those countries really use for each text
| (Q-32; sources in docs/08-legal/legal-page-names.md). `imprint` is the seller identification page every
| country asks for: Impressum (DE), Mentions légales (FR), Bedrijfsgegevens (NL), Q-121.
*/

return [
    /** Folder (relative to the Laravel root) `legal:import-drafts` reads when no folder is given; it exists on a developer machine only, never on the server. */
    'draft_import_directory' => '../docs/08-legal/templates',

    /** A line holding one of these phrases is a drafting note for staff: customers never see it (page, PDF, consent box) and the launch check reports every published text that still carries it (TD-005, TD-013, TD-161, TD-199). */
    'draft_notice_markers' => ['TASLAK METİN', 'YAYINDAN ÖNCE HUKUKÇU ONAYI'],

    /** The outward services that can receive personal data; each switched-on one needs an entry in `legal.data_transfers` (KVG-22, KVG-23). */
    'transfer_integrations' => ['payment', 'google_analytics', 'meta', 'google_merchant', 'ai', 'e_invoice', 'sms', 'turnstile', 'google_drive'],

    /** The same legal failure (an unfillable contract, a missing PDF copy) is reported to the administrators once in this time. */
    'alert_quiet_seconds' => 3600,

    /** Documents whose new version is announced to every member (LEG-03-0123); an ordinary correction of other texts is not. */
    /** The language whose publication starts the announcement; the member panel is Turkish (CP-04), so one version, one notice. */
    'member_notice_locale' => 'tr',

    'member_notice_documents' => ['terms_of_use', 'privacy_policy', 'kvkk_notice'],

    'pages' => [
        'contracts_index' => ['tr' => 'sozlesmelerimiz', 'en' => 'contracts', 'de' => 'vertraege', 'fr' => 'cgu', 'nl' => 'voorwaarden'],
        'terms_of_use' => ['tr' => 'uyelik-sozlesmesi', 'en' => 'membership-agreement', 'de' => 'mitgliedschaftsvertrag', 'fr' => 'contrat-d-adhesion', 'nl' => 'lidmaatschapsovereenkomst'],
        'distance_sales_contract' => ['tr' => 'mesafeli-satis-sozlesmesi', 'en' => 'distance-sales-agreement', 'de' => 'fernabsatzvertrag', 'fr' => 'contrat-de-vente-a-distance', 'nl' => 'overeenkomst-op-afstand'],
        'preliminary_information_form' => ['tr' => 'on-bilgilendirme-formu', 'en' => 'preliminary-information-form', 'de' => 'vorab-informationsformular', 'fr' => 'formulaire-d-information-prealable', 'nl' => 'voorafgaande-informatieformulier'],
        'site_terms' => ['tr' => 'kullanim-kosullari', 'en' => 'terms-of-use', 'de' => 'nutzungsbedingungen', 'fr' => 'conditions-d-utilisation', 'nl' => 'gebruiksvoorwaarden'],
        'order_terms' => ['tr' => 'siparis-ve-ozel-uretim-sartlari', 'en' => 'order-and-custom-production-terms', 'de' => 'bestell-und-massanfertigungsbedingungen', 'fr' => 'conditions-de-commande-et-de-fabrication-sur-mesure', 'nl' => 'bestel-en-maatwerkvoorwaarden'],
        'installation_terms' => ['tr' => 'montaj-ve-uygulama-sartlari', 'en' => 'installation-and-application-terms', 'de' => 'montage-und-anwendungsbedingungen', 'fr' => 'conditions-de-pose-et-d-application', 'nl' => 'montage-en-toepassingsvoorwaarden'],
        'measurement_info' => ['tr' => 'olcu-alma-bilgilendirmesi', 'en' => 'measurement-information', 'de' => 'messinformationen', 'fr' => 'informations-sur-la-mesure', 'nl' => 'meetinformatie'],
        'policies_index' => ['tr' => 'politikalarimiz', 'en' => 'policies', 'de' => 'richtlinien', 'fr' => 'politiques', 'nl' => 'beleid'],
        'return_policy' => ['tr' => 'iade-degisim-ve-cayma-hakki', 'en' => 'return-exchange-and-withdrawal-right', 'de' => 'rueckgabe-umtausch-und-widerrufsrecht', 'fr' => 'droit-de-retour-d-echange-et-de-retractation', 'nl' => 'retour-omruil-en-herroepingsrecht'],
        'delivery_policy' => ['tr' => 'teslimat-ve-kargo', 'en' => 'delivery-and-shipping', 'de' => 'lieferung-und-versand', 'fr' => 'livraison-et-expedition', 'nl' => 'levering-en-verzending'],
        'international_delivery_policy' => ['tr' => 'yurt-disi-teslimat-ve-gumruk', 'en' => 'international-delivery-and-customs', 'de' => 'internationale-lieferung-und-zoll', 'fr' => 'livraison-internationale-et-douane', 'nl' => 'internationale-levering-en-douane'],
        'payment_policy' => ['tr' => 'odeme-ve-taksit-secenekleri', 'en' => 'payment-and-installment-options', 'de' => 'zahlung-und-ratenzahlungsoptionen', 'fr' => 'paiement-et-options-de-paiement-echelonne', 'nl' => 'betaling-en-termijnbetalingsopties'],
        'warranty_policy' => ['tr' => 'garanti-ve-satis-sonrasi-destek', 'en' => 'warranty-and-after-sales-support', 'de' => 'garantie-und-kundendienst', 'fr' => 'garantie-et-support-apres-vente', 'nl' => 'garantie-en-nazorg'],
        'imprint' => ['tr' => 'satici-bilgileri', 'en' => 'seller-information', 'de' => 'verkaeuferinformationen', 'fr' => 'informations-sur-le-vendeur', 'nl' => 'verkoperinformatie'],
        'privacy_policy' => ['tr' => 'gizlilik-politikasi', 'en' => 'privacy-policy', 'de' => 'datenschutzerklaerung', 'fr' => 'politique-de-confidentialite', 'nl' => 'privacybeleid'],
        'kvkk_notice' => ['tr' => 'kvkk-aydinlatma-metni', 'en' => 'kvkk-information-notice', 'de' => 'kvkk-informationshinweis', 'fr' => 'avis-d-information-kvkk', 'nl' => 'kvkk-informatiebericht'],
        'cookie_policy' => ['tr' => 'cerez-politikasi', 'en' => 'cookie-policy', 'de' => 'cookie-richtlinie', 'fr' => 'politique-de-cookies', 'nl' => 'cookiebeleid'],
        'explicit_consent_text' => ['tr' => 'acik-riza-metni', 'en' => 'explicit-consent-text', 'de' => 'einwilligungstext', 'fr' => 'texte-de-consentement-explicite', 'nl' => 'toestemmingsverklaring'],
        'marketing_consent_text' => ['tr' => 'ticari-elektronik-ileti-onayi', 'en' => 'commercial-electronic-message-consent', 'de' => 'einwilligung-zu-kommerziellen-elektronischen-mitteilungen', 'fr' => 'consentement-aux-messages-electroniques-commerciaux', 'nl' => 'toestemming-voor-commerciele-elektronische-berichten'],
    ],

    /*
    | The two groups the legal pages are gathered in (spec 088, ADR-0782): the group page (`index`, a legal document of its own whose short text
    | opens the page) and the documents it lists, in the order shown. A group page lists only the documents published in the visitor's language.
    */
    'groups' => [
        'contracts' => ['index' => 'contracts_index', 'documents' => ['terms_of_use', 'distance_sales_contract', 'preliminary_information_form', 'site_terms', 'order_terms', 'installation_terms', 'measurement_info']],
        // `pages`: content pages (CorporatePageKey values) the group lists after its documents, on its group page, in its mirror, in its
        // breadcrumb menu and in its sitemap file; they are edited under Settings › Legal (ADR-0827, user decision 17.12.2026).
        // `sitemap_routes`: fixed storefront pages (`store_pages.php` keys) listed in the group's sitemap file only (ADR-0838).
        'policies' => ['index' => 'policies_index', 'documents' => ['return_policy', 'delivery_policy', 'international_delivery_policy', 'payment_policy', 'warranty_policy', 'imprint', 'privacy_policy', 'kvkk_notice', 'cookie_policy', 'explicit_consent_text', 'marketing_consent_text'], 'pages' => ['child_safety'], 'sitemap_routes' => ['cookie.preferences', 'privacy.request']],
    ],

    /** The documents the footer of every page links to (YSL-03); the other documents are reached through their group page. */
    'footer' => ['distance_sales_contract', 'preliminary_information_form', 'kvkk_notice', 'cookie_policy', 'return_policy', 'delivery_policy', 'privacy_policy', 'terms_of_use', 'imprint'],

    /*
    | Statutory periods a legal text names (docs/08-legal/legal-pages.md §3). The withdrawal period itself is the setting
    | `returns.withdrawal_days`; the number below is the legal minimum a text states while that setting is empty
    | (2011/83/EU art. 9, Mesafeli Sözleşmeler Yönetmeliği m. 9).
    */
    // How far back the publish form's start may lie (it is filled when the form opens) before it counts as a past date.
    'publish_past_tolerance_minutes' => 10,

    // Days before the statutory refund deadline of a withdrawal from which staff are warned.
    'refund_warning_days' => 4,

    'periods' => [
        'minimum_withdrawal_days' => 14,
        // Statutory deadlines that do not follow a longer shop-granted withdrawal period (2011/83/EU art. 13-14, Yönetmelik m. 12-13).
        'withdrawal_refund_days' => 14,
        'withdrawal_return_days' => 14,
        'stockout_notice_days' => 3,
        'stockout_refund_days' => 14,
        'force_majeure_days' => 30,
        // Retention periods a privacy text names (data-retention.md §2; the lawyer confirms them, Q-14 and Q-67).
        'record_retention_years' => 10,
        'cookie_consent_retention_years' => 3,
        'buyer_key_retention_months' => 24,
        'cod_refusal_retention_months' => 24,
        // Visit contacts and signatures: the warranty and service period after the visit.
        'service_record_retention_years' => 4,
        'consent_proof_retention_years' => 3,
        'request_retention_years' => 3,
        'abandoned_checkout_days' => 90,
        'security_log_retention_years' => 2,
        // KVKK complaint windows (art. 14) and the age under which no data is knowingly collected.
        'complaint_days' => 30,
        'complaint_limit_days' => 60,
        'minimum_age' => 18,
    ],

    /*
    | Former names (language => former slug => document code); each answers with a single 301 to the current address (YSA-03). Empty: the
    | names of the first version were never public, so none redirects (ADR-0782).
    */
    'former_slugs' => [],
];
