<?php

declare(strict_types=1);

namespace App\Filament\Customer\Schemas;

use App\Services\Identity\PhoneCountries;
use App\Services\Identity\PhoneDefaultCountry;
use App\Services\Identity\PhoneDisplay;
use App\Services\Identity\PhoneNormalizer;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * The flag country-code picker and the number field used wherever a customer types a phone number (MUS-36, MUS-37). The chosen
 * country reads a number written without a country code; a leading `+` or `00` always wins (MUS-34).
 */
final class PhoneFields
{
    public const string COUNTRY = 'phone_country';

    public static function country(): Select
    {
        return Select::make(self::COUNTRY)->label(__('customer.profile.phone_country'))->options(static fn (): array => app(PhoneCountries::class)->options())
            ->searchable()->required()->selectablePlaceholder(false)->default(static fn (): string => app(PhoneDefaultCountry::class)->code());
    }

    public static function number(string $label): TextInput
    {
        return TextInput::make('phone')->label($label)->tel()->maxLength(32)->autocomplete('tel')
            ->live(onBlur: true)
            ->afterStateUpdated(static function (Get $get, Set $set, mixed $state): void {
                $e164 = is_string($state) ? self::normalize($state, $get(self::COUNTRY)) : null;

                if ($e164 === null) {
                    return;
                }

                // +90…, 0090…, 90…, 0… and bare digits all end up as the same national digits, with the country picked to match.
                $set('phone', app(PhoneDisplay::class)->forField($e164));
                $set(self::COUNTRY, app(PhoneCountries::class)->of($e164));
            })
            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                if (filled($value) && self::normalize((string) $value, $get(self::COUNTRY)) === null) {
                    $fail((string) __('customer.profile.phone_invalid'));
                }
            });
    }

    public static function normalize(string $number, mixed $country): ?string
    {
        return app(PhoneNormalizer::class)->toE164($number, is_string($country) && $country !== '' ? $country : null);
    }
}
