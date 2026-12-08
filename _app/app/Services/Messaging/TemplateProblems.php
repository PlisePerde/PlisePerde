<?php

declare(strict_types=1);

namespace App\Services\Messaging;

/**
 * Finds what must never reach a customer in finished message text: a raw translation key, an unfilled ":placeholder" or Blade
 * syntax (T-2.12.06, OTM-08). One detector for e-mail and SMS.
 */
final class TemplateProblems
{
    private const string RAW_KEY = '/\b(?:mail|invoice_mail|store|admin|customer|auth|errors|documents|legal|seo|sms|automation_mail)\.[a-z_]+(?:\.[a-z_]+)+\b/';

    private const string PLACEHOLDER = '/(?<![\w\/:]):[a-z_]{3,}\b/';

    private const string SYNTAX = '/\{\{|\}\}|@(?:if|foreach|php|lang|include)\b/';

    /**
     * @return string|null `raw_translation_key`, `unfilled_placeholder`, `template_syntax` or null when the text is clean
     */
    public static function find(string $text): ?string
    {
        return match (true) {
            preg_match(self::RAW_KEY, $text) === 1 => 'raw_translation_key',
            preg_match(self::PLACEHOLDER, $text) === 1 => 'unfilled_placeholder',
            preg_match(self::SYNTAX, $text) === 1 => 'template_syntax',
            default => null,
        };
    }
}
