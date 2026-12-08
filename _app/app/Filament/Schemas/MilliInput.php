<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Shipping\RateTierForm;
use Filament\Forms\Components\TextInput;

/**
 * Edits an integer stored in thousandths (desi, kilograms) as a decimal with up to three places; integer maths both ways.
 */
final class MilliInput
{
    public static function make(string $name): TextInput
    {
        return TextInput::make($name)
            ->rule('regex:/^\d+([.,]\d{1,3})?$/')
            ->formatStateUsing(static fn (mixed $state): ?string => $state === null || $state === '' ? null : RateTierForm::fromMilli((int) $state))
            ->dehydrateStateUsing(static fn (mixed $state): ?int => $state === null || $state === '' ? null : RateTierForm::toMilli((string) $state));
    }
}
