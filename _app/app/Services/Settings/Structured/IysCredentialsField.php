<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

/**
 * `messaging.iys_credentials`: {username, password, iys_code}, read by the İYS REST provider.
 */
final class IysCredentialsField extends FixedCredentialsField
{
    protected function keys(): array
    {
        return ['username', 'password', 'iys_code'];
    }

    protected function labels(): string
    {
        return 'iys';
    }
}
