<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use BackedEnum;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Select options keyed by the stored value (the form state stays a plain string), with the labels the enum itself gives (`HasLabel`).
 */
final class EnumOptions
{
    /**
     * @param  class-string<BackedEnum&HasLabel>  $enum
     * @return array<string, string>
     */
    public static function for(string $enum): array
    {
        $options = [];

        foreach ($enum::cases() as $case) {
            $label = $case->getLabel();
            $options[(string) $case->value] = $label instanceof Htmlable ? $label->toHtml() : (string) $label;
        }

        return $options;
    }
}
