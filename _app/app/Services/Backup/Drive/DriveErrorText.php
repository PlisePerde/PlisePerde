<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Services\Invoicing\ProviderMessageRedactor;

/**
 * A Drive failure in words a person can act on, followed by the technical line with secrets masked (DA-03).
 */
final class DriveErrorText
{
    /** @var array<string, string> pattern in the raw message => language key */
    private const array KNOWN = [
        '/archive password/i' => 'archive_password',
        '/not (yet )?configured|credentials? (are )?missing|no credentials|folder is not set/i' => 'not_configured',
        '/invalid_grant|invalid JWT|private key|HTTP 401|\b401\b/i' => 'credentials',
        '/HTTP 403|\b403\b|insufficient|permission/i' => 'permission',
        '/HTTP 404|\b404\b|not found/i' => 'folder',
        '/quota|storageQuotaExceeded/i' => 'quota',
        '/timed out|could not resolve|connection/i' => 'network',
    ];

    /** Kinds raised by our own settings checks: the sentence says everything and the English technical line would only repeat it. */
    private const array SELF_EXPLAINING = ['archive_password', 'not_configured'];

    public static function of(string $raw): string
    {
        $kind = array_find(self::KNOWN, static fn (string $name, string $pattern): bool => preg_match($pattern, $raw) === 1) ?? 'other';

        if (in_array($kind, self::SELF_EXPLAINING, true)) {
            return (string) __('order_ops.drive.errors.'.$kind);
        }

        return __('order_ops.drive.errors.'.$kind).' '.__('order_ops.drive.technical', ['detail' => ProviderMessageRedactor::redact($raw)]);
    }
}
