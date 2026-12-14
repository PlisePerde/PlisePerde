<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Services\Regions\BaseCurrency;
use App\ValueObjects\Money;
use Locale;
use NumberFormatter;

/**
 * Single place that turns Money into display text (DS-18); uses integer maths only.
 */
final class MoneyFormatter
{
    private const string TURKISH_LANGUAGE = 'tr';

    private const string TURKISH_LIRA = 'TRY';

    /** The lira's own sign, written in every language (ICU spells the code `TRY` outside Turkish). */
    private const string TURKISH_LIRA_SYMBOL = '₺';

    private const string NO_BREAK_SPACE = "\u{00A0}";

    private const string NARROW_NO_BREAK_SPACE = "\u{202F}";

    /** @var array<string, NumberFormatter> one formatter per locale and kind, built on first use (a document prints many lines) */
    private array $formatters = [];

    /**
     * @param  bool  $exact  keep a zero fraction in Turkish too (`₺1.225,00`): a priced document lines its amounts up on the decimal mark
     */
    public function format(Money $money, string $locale, bool $exact = false): string
    {
        $symbols = $this->formatter($locale, NumberFormatter::DECIMAL);
        $groupSeparator = $symbols->getSymbol(NumberFormatter::GROUPING_SEPARATOR_SYMBOL);
        $decimalSeparator = $symbols->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);

        $number = $this->formatNumber($money, $groupSeparator, $decimalSeparator, $this->usesTurkishLira($money, $locale) && ! $exact);

        return $this->wrapWithCurrency($money, $locale, $number);
    }

    /**
     * An amount that comes as plain minor units and a currency code (a report row, a list column): the decimal places of the
     * currency are read from the `currencies` table, so a currency without cents is not shown with two.
     */
    public function formatMinor(int $minor, string $currencyCode, string $locale, bool $exact = false): string
    {
        return $this->format(Money::ofMinor($minor, $currencyCode, app(BaseCurrency::class)->exponentOf($currencyCode)), $locale, $exact);
    }

    /**
     * The unit shown next to an amount of this currency in this language (`₺` for lira everywhere, otherwise the ICU symbol),
     * for the suffix of an input that holds a bare amount.
     */
    public function unitSymbol(string $currencyCode, string $locale): string
    {
        if ($currencyCode === self::TURKISH_LIRA) {
            return self::TURKISH_LIRA_SYMBOL;
        }

        return $this->formatter($locale.'@currency='.$currencyCode, NumberFormatter::CURRENCY)->getSymbol(NumberFormatter::CURRENCY_SYMBOL);
    }

    /**
     * The decimal mark of a locale (`,` for Turkish, `.` for English): the one place a figure typed into a sentence asks for it.
     */
    public function decimalSeparator(string $locale): string
    {
        return $this->formatter($locale, NumberFormatter::DECIMAL)->getSymbol(NumberFormatter::DECIMAL_SEPARATOR_SYMBOL);
    }

    /**
     * A rate kept in basis points (1/100 of a percent) as text, written like the format table of translation.md Section 6:
     * Turkish puts the sign in front (`%12,5`), English and Dutch attach it (`12.5%`, `12,5%`), German separates it with a
     * no-break space (`12,5 %`) and French with a narrow one (ADR 0147). A zero fraction is not written (`%25`).
     */
    public function percent(int $basisPoints, string $locale): string
    {
        $number = $this->percentNumber($basisPoints, $locale);

        return match ($this->languageOf($locale)) {
            self::TURKISH_LANGUAGE => '%'.$number,
            'en', 'nl' => $number.'%',
            'fr' => $number.self::NARROW_NO_BREAK_SPACE.'%',
            default => $number.self::NO_BREAK_SPACE.'%',
        };
    }

    /**
     * The same figure without the sign, for a sentence whose wording already places it (`:percent`), integer maths only.
     */
    public function percentNumber(int $basisPoints, string $locale): string
    {
        $absolute = abs($basisPoints);
        $fraction = rtrim(str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT), '0');
        $number = ($basisPoints < 0 ? '-' : '').intdiv($absolute, 100);

        return $fraction === '' ? $number : $number.$this->decimalSeparator($locale).$fraction;
    }

    private function formatter(string $locale, int $style): NumberFormatter
    {
        return $this->formatters[$locale.'|'.$style] ??= new NumberFormatter($locale, $style);
    }

    private function usesTurkishLira(Money $money, string $locale): bool
    {
        return $money->currencyCode === self::TURKISH_LIRA && $this->languageOf($locale) === self::TURKISH_LANGUAGE;
    }

    private function formatNumber(Money $money, string $groupSeparator, string $decimalSeparator, bool $dropZeroFraction): string
    {
        $absolute = ltrim((string) $money->minor, '-');
        $absolute = str_pad($absolute, $money->exponent + 1, '0', STR_PAD_LEFT);

        $whole = $money->exponent === 0 ? $absolute : substr($absolute, 0, -$money->exponent);
        $fraction = $money->exponent === 0 ? '' : substr($absolute, -$money->exponent);

        // Groups are cut from the right on the digits only: the separator may be several bytes (the French narrow no-break space),
        // so the joined text is never reversed byte by byte.
        $grouped = implode($groupSeparator, array_reverse(array_map(strrev(...), str_split(strrev($whole), 3))));
        $isWhole = $fraction === '' || (int) $fraction === 0;

        $text = ($dropZeroFraction && $isWhole) || $fraction === '' ? $grouped : $grouped.$decimalSeparator.$fraction;

        return $money->minor < 0 ? '-'.$text : $text;
    }

    private function wrapWithCurrency(Money $money, string $locale, string $number): string
    {
        $currency = $this->formatter($locale.'@currency='.$money->currencyCode, NumberFormatter::CURRENCY);
        $symbol = $money->currencyCode === self::TURKISH_LIRA ? self::TURKISH_LIRA_SYMBOL : $currency->getSymbol(NumberFormatter::CURRENCY_SYMBOL);
        $pattern = explode(';', $currency->getPattern())[0];

        $template = preg_replace('/[#,0.]+/', '{number}', $pattern) ?? '{number}';

        // ICU keeps a currency code apart from the digits (`TRY 1,250.50`, but `€1,250.50`).
        if (preg_match('/\p{L}$/u', $symbol) === 1) {
            $template = str_replace('¤{number}', '¤'.self::NO_BREAK_SPACE.'{number}', $template);
        }

        // The minus sign leads the whole text (`-₺0,05`), never sits between the sign of the currency and the digits.
        $negative = str_starts_with($number, '-');

        return ($negative ? '-' : '').str_replace(['{number}', '¤'], [ltrim($number, '-'), $symbol], $template);
    }

    private function languageOf(string $locale): string
    {
        return (string) Locale::getPrimaryLanguage($locale);
    }
}
