<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Auth\MultiFactor\Contracts\MultiFactorAuthenticationProvider;
use Filament\Auth\MultiFactor\Email\EmailAuthentication;

/**
 * The second factors of the admin panel (PNL-12). The authenticator app with recovery codes is always offered, so a failing mail
 * server never locks staff out; the e-mail code is an extra that the settings may switch off. Outside a local machine the second
 * factor is always required; locally only `security.mfa_required` turns it on.
 */
final class AdminMultiFactor
{
    /**
     * @return list<MultiFactorAuthenticationProvider>
     */
    public static function providers(): array
    {
        $providers = [AppAuthentication::make()->recoverable()];

        if (config()->boolean('security.mfa_email_factor')) {
            $providers[] = EmailAuthentication::make();
        }

        return $providers;
    }

    public static function isRequired(): bool
    {
        return config()->boolean('security.mfa_required') || ! app()->isLocal();
    }
}
