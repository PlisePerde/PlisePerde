<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Storefront texts the panel may override (ADR-0334)
|--------------------------------------------------------------------------
| Language file groups whose single texts staff may replace per language. Texts that carry a legal meaning
| (checkout_legal, legal_copy, withdrawal, consumer_rights, eu_obligations, product_safety) stay in the reviewed language
| files, and so do the panel and validation texts; e-mail groups are listed apart in `mail_groups` (ADR 0690).
*/

return [
    'groups' => [
        'blog', 'catalogue', 'checkout_flow', 'contact_form', 'contact_page', 'errors', 'gallery', 'listing', 'measure_guarantee',
        'product_extras', 'product_page', 'samples', 'saved', 'search_pages', 'search_results', 'store', 'storefront_states', 'wizard', 'wizard_details',
    ],

    // E-mail text groups staff may replace from the notification template screen (ADR 0690). The legal parts below stay in the
    // reviewed language files.
    'mail_groups' => ['mail', 'automation_mail', 'notice_mail', 'review_mail'],

    // Keys (exact) or key prefixes (ending with a dot) of the replaceable groups that carry a legal meaning or a security
    // purpose: withdrawal exemption and period notices, the privacy-notice declaration, the made-to-measure confirmation, contract and
    // consent texts, legal updates, privacy notice, company identity lines, one-time code and password reset.
    'protected_keys' => [
        'mail.order.withdrawal_exempt', 'mail.legal_update.', 'mail.privacy.', 'mail.chrome.', 'mail.otp.', 'mail.password_reset.',
        'store.cart.withdrawal_exempt', 'store.wizard.withdrawal_exempt', 'store.wizard.withdrawal_period', 'store.checkout.measure_confirmation',
        'store.legal.', 'store.consent.', 'checkout_flow.privacy_read',
    ],

    // Longest replacement text.
    'max_length' => 2000,
];
