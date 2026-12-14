<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Translation gate (docs/01-rules/translation.md CEV-16, CEV-21, CEV-33…CEV-35)
|--------------------------------------------------------------------------
| `lang:missing` fails when a value of another language is still the default-language text. The lists below are the
| reviewed exceptions: every entry was checked by hand and is the correct word in that language too.
*/

return [
    // Files that exist in the default language only: the admin panel is Turkish (Q-29), so the settings label catalog is not translated.
    'default_language_only_files' => ['admin_ops', 'settings_fields', 'admin_dashboard', 'admin_reports', 'model_labels', 'audit_log', 'mail_templates', 'product_form', 'settings_form', 'settings_security', 'settings_hints', 'job_materials', 'stock_columns', 'segments_job', 'documents_admin', 'returns_admin', 'service_admin', 'appointment_calendar', 'admin_list_filters', 'admin_queue_tables', 'appointment_infolist', 'bank_transfer_infolist', 'order_infolist', 'order_ops', 'panel_columns', 'privacy_detail', 'purchase_order_actions', 'settings_choices', 'template_languages', 'admin_locales', 'price_entry', 'campaigns', 'admin_operations', 'product_publication', 'option_defaults', 'option_rule_checks', 'media_admin', 'content_block_fields', 'content_schedule', 'menu_checks', 'legal_review', 'instagram_alerts', 'category_cover', 'media_alt_report', 'production_schedule', 'staff_alerts', 'integration_warnings', 'failed_jobs', 'notification_followups', 'admin_moderation', 'admin_visits', 'admin_category_order', 'admin_urls', 'admin_roles', 'admin_users', 'admin_lists', 'admin_consent', 'admin_uninvoiced', 'settings_flow', 'settings_rules', 'coupon_hints', 'consumer_rights_admin', 'content_followups', 'admin_prerequisites', 'notification_templates'],

    // Brand names, units, abbreviations and loanwords that are written the same in every language.
    'shared_terms' => [
        'SEO', 'SKU', 'MPN', 'IBAN', 'SMS', 'mm', 'mm²', 'min', 'max', 'Blog', 'Spam', 'Webhook', 'Segment', 'Showroom',
        ':width × :height cm', ':value cm', ':min–:max cm', ':width × :height mm', 'WhatsApp', 'Telegram', 'Instagram', 'Google Merchant Center', 'Merchant API',
        'Paraşüt', 'Logo İşbaşı', 'Logo', 'iyzico', 'iyzico e-Arşiv', 'PDF', 'Staging', 'UBL', 'e-Arşiv', 'e-Fatura', 'İşbaşı', 'Test', 'CSV', 'Excel (.xlsx)', 'Google Drive', 'Drive',
    ],

    // Words spelled the same in the default language and in one other language (language code => words).
    'cognates' => [
        'en' => ['Motor', 'Panel', 'Video'],
        'de' => ['Motor', 'Panel', 'Video', 'Katalog', 'Liste', 'Termin', 'Profil', 'Telefon', 'Kanal', 'Firma', 'Menü'],
        'fr' => ['Liste', 'Profil'],
        'nl' => ['Motor', 'Video', 'Adres', 'Adres (slug)'],
    ],

    // Punctuation spacing mistakes (language code => pattern); reported as warnings. French puts a narrow no-break space
    // before : ; ! ? % (ADR 0147), never a normal or a wide one.
    'spacing_mistakes' => [
        'fr' => '/[ \x{00A0}](?=[;!?%]|:(?![A-Za-z_\/]))/u',
    ],

    // Letters only the default language uses (default language code => letters); one of them in another language means
    // a fragment was left untranslated.
    'source_only_letters' => [
        'tr' => 'ğĞşŞıİ',
    ],
];
