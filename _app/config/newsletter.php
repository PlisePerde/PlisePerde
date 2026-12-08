<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Newsletter double opt-in (docs/08-legal/iys.md IYS-08, docs/05-storefront/page-map.md)
|--------------------------------------------------------------------------
| Consent is written when the confirmation link is confirmed, never on form submission.
*/

return [
    'confirm_ttl_hours' => 48,

    // Path segment of the confirmation page per language: "/{slug}/{token}/" (Turkish) or "/{locale}/{slug}/{token}/".
    'confirm_slugs' => ['tr' => 'bulten-onay', 'en' => 'newsletter-confirm', 'de' => 'newsletter-bestaetigung', 'fr' => 'confirmation-newsletter', 'nl' => 'nieuwsbrief-bevestiging'],
];
