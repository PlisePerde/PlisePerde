<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Logging\MaskSensitiveLogData;

/**
 * An integrator may quote the buyer back in an error text. Before such a text is stored (`invoices.last_error`, the outbox) or shown
 * in the panel, e-mail addresses, long tokens, IBANs, tax or identity numbers and phone numbers are masked (KVKK/GDPR).
 */
final class ProviderMessageRedactor
{
    private const string MASK = '***';

    /** @var list<string> */
    private const array PATTERNS = [
        '/\b[A-Z]{2}\d{2}(?: ?[A-Z0-9]{4}){3,7}(?: ?[A-Z0-9]{1,3})?\b/',
        '/(?<![\w+])\+\d[\d ()]{8,18}\d(?!\d)/',
        '/(?<!\d)0 ?\(?\d{3}\)? ?\d{3} ?\d{2} ?\d{2}(?!\d)/',
        '/(?<!\d)\d{10,11}(?!\d)/',
    ];

    /**
     * A secret written with its name ("access_token=abc", "\"client_secret\": \"abc\"", "Bearer abc") is hidden whatever its
     * length: a short one does not look like a token on its own. The name stays, so the text still says what was refused.
     */
    private const string NAMED_SECRET = '/((?:access_token|refresh_token|id_token|client_secret|secret_key|private_key|api_key|apikey|password|passwd|token|secret)["\']?\s*[=:]\s*["\']?|\bBearer\s+)[^\s"\'&,;}]+/i';

    public static function redact(string $message): string
    {
        $named = preg_replace(self::NAMED_SECRET, '$1'.self::MASK, $message) ?? self::MASK;

        return preg_replace(self::PATTERNS, self::MASK, (new MaskSensitiveLogData)->redactText($named)) ?? self::MASK;
    }
}
