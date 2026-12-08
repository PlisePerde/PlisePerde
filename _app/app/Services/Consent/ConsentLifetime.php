<?php

declare(strict_types=1);

namespace App\Services\Consent;

use App\Settings\LegalSettings;

/**
 * How long a stored cookie choice stays valid before the banner asks again (KVG-14, Q-85). One source for the consent script, the
 * consent cookie's lifetime and the duration printed in the cookie register: the panel setting, else the documented default.
 */
final readonly class ConsentLifetime
{
    public function __construct(private LegalSettings $settings) {}

    public function days(): int
    {
        $configured = $this->settings->cookie_consent_ttl_days;

        return $configured !== null && $configured > 0 ? $configured : config()->integer('cookies.consent_default_ttl_days');
    }
}
