<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Localization\MinorUnits;
use Filament\Forms\Components\TextInput;

/**
 * Edits an integer stored in hundredths (kuruş via make(), basis points via percent()) as a two-decimal number, with exact integer
 * maths on the way back so no float ever reaches the database (ADR-0009, DBC-10). The scale is fixed at two
 * decimals on purpose: every currency the shop sells in has exponent 2 (ADR-0163), so a currency without minor
 * units (JPY) would need its own input rather than a silent scale change here (CurrencyExponentTest guards this).
 */
final class MinorUnitInput
{
    /** The amounts the panel itself shows (`1.250,00`) are accepted back, next to `1250,5` and the English `1,250.00`; MinorUnits::parse() reads all of them. */
    private const string AMOUNT = '(\d{1,15}([.,]\d{1,2})?|[1-9]\d{0,2}(\.\d{3})+(,\d{1,2})?|[1-9]\d{0,2}(,\d{3})+(\.\d{1,2})?)';

    public const string PATTERN = '/^'.self::AMOUNT.'$/';

    public const string SIGNED_PATTERN = '/^-?'.self::AMOUNT.'$/';

    /**
     * @param  bool  $signed  a negative amount is allowed (a price reduction, FYT-25)
     */
    public static function make(string $name, bool $signed = false): TextInput
    {
        return self::base($name, $signed)
            ->dehydrateStateUsing(static fn (mixed $state): int => self::isBlank($state) ? 0 : self::parseSigned((string) $state));
    }

    /**
     * For a nullable column where an empty box means "no value" and must not become a real zero price.
     */
    public static function makeNullable(string $name, bool $signed = false): TextInput
    {
        return self::base($name, $signed)
            ->dehydrateStateUsing(static fn (mixed $state): ?int => self::isBlank($state) ? null : self::parseSigned((string) $state));
    }

    /**
     * A percent typed with two decimals and stored as basis points (12.50 % becomes 1250, 1 bp = 0.01 %): the same integer maths as
     * a money amount, named for what it holds so the field reads as a percent, not as currency.
     */
    public static function percent(string $name, bool $signed = false): TextInput
    {
        return self::make($name, $signed);
    }

    public static function format(int $minor): string
    {
        return MinorUnits::format($minor);
    }

    public static function parse(string $value): int
    {
        return MinorUnits::parse($value);
    }

    public static function parseSigned(string $value): int
    {
        return MinorUnits::parseSigned($value);
    }

    private static function base(string $name, bool $signed): TextInput
    {
        return TextInput::make($name)
            ->inputMode('decimal')
            ->regex($signed ? self::SIGNED_PATTERN : self::PATTERN)
            ->validationMessages(['regex' => (string) __('admin.errors.minor_unit_format')])
            ->formatStateUsing(static fn (mixed $state): ?string => self::isBlank($state) ? null : self::format((int) $state));
    }

    private static function isBlank(mixed $state): bool
    {
        return $state === null || $state === '';
    }
}
