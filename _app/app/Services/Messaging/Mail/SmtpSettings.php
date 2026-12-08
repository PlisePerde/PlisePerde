<?php

declare(strict_types=1);

namespace App\Services\Messaging\Mail;

use App\Settings\MessagingSettings;
use Throwable;

/**
 * The SMTP account entered in the panel (`messaging.smtp_credentials`) as mailer configuration. Without a host there,
 * or when the settings cannot be read, the `.env` account stays. Alert mailers have their own `.env` account (Q-40).
 */
final readonly class SmtpSettings
{
    /**
     * @param  array<string, mixed>  $config  the `.env` based mailer configuration
     * @return array<string, mixed>
     */
    public function apply(array $config): array
    {
        try {
            $stored = app(MessagingSettings::class)->smtp_credentials;
        } catch (Throwable $exception) {
            report($exception);

            return $config;
        }

        $host = trim((string) ($stored['host'] ?? ''));

        if ($host === '') {
            return $config;
        }

        $encryption = (string) ($stored['encryption'] ?? 'tls');
        $port = (int) ($stored['port'] ?? 0) ?: ($encryption === 'ssl' ? 465 : 587);
        $username = trim((string) ($stored['username'] ?? ''));
        $password = (string) ($stored['password'] ?? '');

        return [
            ...$config,
            // A full DSN from the environment would otherwise win over the panel account.
            'url' => null,
            'host' => $host,
            'port' => $port,
            'scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            // STARTTLS is demanded unless the connection is TLS from the start or "none" was chosen on purpose.
            'require_tls' => $encryption !== 'ssl' && $encryption !== 'none',
            'auto_tls' => $encryption !== 'none',
            'username' => $username === '' ? null : $username,
            'password' => $password === '' ? null : $password,
        ];
    }
}
