<?php

declare(strict_types=1);

namespace App\Enums;

use App\Services\Catalog\DimensionParser;
use App\ValueObjects\Dimensions;

/**
 * The units a visitor may type sizes in (W-09). The shop stores millimetres whatever was typed.
 */
enum LengthUnit: string
{
    case Centimetre = 'cm';

    case Millimetre = 'mm';

    case Inch = 'in';

    /** An inch is exactly 25.4 mm, so thousandths of an inch convert in whole numbers. */
    private const int MM_PER_10000_THOUSANDTHS = 254;

    private const int THOUSANDTHS = 1000;

    private const int INCH_SCALE = 10000;

    private const int HUNDREDTHS_PER_INCH = 100;

    public function toMillimetres(string $text, DimensionParser $parser): ?int
    {
        $text = trim($text);

        if ($this === self::Centimetre) {
            return $parser->toMillimetres($text);
        }

        if ($this === self::Millimetre) {
            return preg_match('/^\d{1,6}$/', $text) === 1 ? (int) $text : null;
        }

        if (preg_match('/^(\d{1,4})(?:[.,](\d{1,3}))?$/', $text, $parts) !== 1) {
            return null;
        }

        $thousandths = (int) $parts[1] * self::THOUSANDTHS + (int) str_pad($parts[2] ?? '', 3, '0');

        return intdiv($thousandths * self::MM_PER_10000_THOUSANDTHS + intdiv(self::INCH_SCALE, 2), self::INCH_SCALE);
    }

    /**
     * How many decimals the box of this unit takes: a millimetre is whole, an inch has thousandths, a centimetre one decimal at most
     * (a millimetre is the smallest stored unit) whatever the setting allows.
     */
    public function inputDecimals(int $centimetreSetting): int
    {
        return match ($this) {
            self::Centimetre => min($centimetreSetting, 1),
            self::Millimetre => 0,
            self::Inch => 3,
        };
    }

    /**
     * Millimetres as the text a visitor reads in this unit.
     */
    public function text(int $millimetres, DimensionParser $parser, string $decimalSeparator): string
    {
        if ($this === self::Centimetre) {
            return $parser->toCentimetreText($millimetres, $decimalSeparator);
        }

        if ($this === self::Millimetre) {
            return (string) $millimetres;
        }

        $hundredths = intdiv($millimetres * self::HUNDREDTHS_PER_INCH * 10 + intdiv(self::MM_PER_10000_THOUSANDTHS, 2), self::MM_PER_10000_THOUSANDTHS);
        $fraction = rtrim(str_pad((string) ($hundredths % self::HUNDREDTHS_PER_INCH), 2, '0', STR_PAD_LEFT), '0');

        return intdiv($hundredths, self::HUNDREDTHS_PER_INCH).($fraction === '' ? '' : $decimalSeparator.$fraction);
    }

    /**
     * A limit in whole centimetres keeps its short form; other units show the converted value.
     */
    public function limitText(?int $millimetres, DimensionParser $parser, string $decimalSeparator): string
    {
        return $this === self::Centimetre ? (string) intdiv($millimetres ?? 0, Dimensions::MM_PER_CM) : $this->text($millimetres ?? 0, $parser, $decimalSeparator);
    }
}
