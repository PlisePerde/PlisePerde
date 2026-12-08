<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

/**
 * `messaging.smtp_credentials`: {host, port, encryption, username, password} (settings-reference.md).
 */
final class SmtpCredentialsField extends FixedCredentialsField
{
    protected function keys(): array
    {
        return ['host', 'port', 'encryption', 'username', 'password'];
    }

    protected function labels(): string
    {
        return 'smtp';
    }

    protected function choices(): array
    {
        return ['encryption' => ['tls', 'ssl', 'none']];
    }
}
