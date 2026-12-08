<?php

declare(strict_types=1);

namespace App\Services\Store\Fields;

use Illuminate\Contracts\Config\Repository;

/**
 * The input mask presets of the input-group component. A pattern uses `#` for a digit, `A` for a letter and `*` for a letter or
 * digit; any other character is written as it is. The date preset follows the shop's date format (config/regional.php).
 */
final readonly class InputMasks
{
    public const array PRESETS = ['phone', 'iban', 'card-last4', 'date'];

    private const string IBAN_PATTERN = '**** **** **** **** **** **** **** **';

    public function __construct(private Repository $config) {}

    /**
     * @return array{pattern: string, inputmode: string, uppercase: bool, placeholder: string}|null null for a preset that does not exist
     */
    public function preset(string $name): ?array
    {
        return match ($name) {
            'phone' => ['pattern' => '### ### ## ##', 'inputmode' => 'tel', 'uppercase' => false, 'placeholder' => '532 123 45 67'],
            'iban' => ['pattern' => self::IBAN_PATTERN, 'inputmode' => 'text', 'uppercase' => true, 'placeholder' => 'XX00 0000 0000 0000 0000 0000 00'],
            'card-last4' => ['pattern' => '####', 'inputmode' => 'numeric', 'uppercase' => false, 'placeholder' => '4242'],
            'date' => $this->date(),
            default => null,
        };
    }

    /**
     * @return array{pattern: string, inputmode: string, uppercase: bool, placeholder: string}
     */
    private function date(): array
    {
        $format = $this->config->string('regional.date_format');
        $pattern = strtr($format, ['d' => '##', 'm' => '##', 'Y' => '####', 'y' => '##']);
        $placeholder = strtr($format, ['d' => 'DD', 'm' => 'MM', 'Y' => 'YYYY', 'y' => 'YY']);

        return ['pattern' => $pattern, 'inputmode' => 'numeric', 'uppercase' => false, 'placeholder' => $placeholder];
    }
}
