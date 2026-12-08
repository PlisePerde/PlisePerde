<?php

declare(strict_types=1);

namespace App\Services\Returns;

use Illuminate\Support\Str;

/**
 * ISO 13616 IBAN check: country length table for the countries the shop refunds to, then the mod-97 check digits (IAD-28).
 */
final class IbanValidator
{
    private const array LENGTHS = ['TR' => 26, 'DE' => 22, 'FR' => 27, 'NL' => 18, 'GB' => 22, 'AT' => 20, 'BE' => 16, 'ES' => 24, 'IT' => 27];

    public function normalize(string $iban): string
    {
        return Str::upper(preg_replace('/\s+/', '', $iban) ?? '');
    }

    public function isValid(string $iban): bool
    {
        $iban = $this->normalize($iban);

        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $iban) !== 1) {
            return false;
        }

        $length = self::LENGTHS[substr($iban, 0, 2)] ?? null;

        if ($length !== null && strlen($iban) !== $length) {
            return false;
        }

        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = '';

        foreach (str_split($rearranged) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char[0]) - 55) : $char;
        }

        return $this->mod97($numeric) === 1;
    }

    private function mod97(string $number): int
    {
        $remainder = 0;

        foreach (str_split($number, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder;
    }
}
