<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Settings\GeneralSettings;

/**
 * Dealer code "PP-101": only the integer is stored; the prefix is a setting and old prefixes keep working (ADR-0019, CP-10).
 */
final readonly class DealerCode
{
    public function __construct(private GeneralSettings $general) {}

    public function format(int $number): string
    {
        return $this->general->dealer_code_prefix.'-'.str_pad((string) $number, $this->general->dealer_code_min_digits, '0', STR_PAD_LEFT);
    }

    /**
     * Accepts "PP-101", "pp-101", "PP101", "pp 101" and any previous prefix; null when the text is not a dealer code.
     */
    public function parse(string $text): ?int
    {
        $compact = (string) preg_replace('/[\s\-_.]+/', '', trim($text));
        $prefixes = [$this->general->dealer_code_prefix, ...$this->general->dealer_code_previous_prefixes];

        foreach ($prefixes as $prefix) {
            $prefix = (string) preg_replace('/[\s\-_.]+/', '', (string) $prefix);

            if ($prefix === '' || strlen($compact) <= strlen($prefix) || strcasecmp(substr($compact, 0, strlen($prefix)), $prefix) !== 0) {
                continue;
            }

            $digits = substr($compact, strlen($prefix));

            if (ctype_digit($digits) && (int) $digits >= 1) {
                return (int) $digits;
            }
        }

        return null;
    }
}
