<?php

declare(strict_types=1);

namespace App\Filament\Contracts;

/**
 * A Filament resource whose records keep their texts in a translation table; the ManagesTranslations page trait reads this.
 */
interface TranslatedResource
{
    /**
     * @return list<string>
     */
    public static function translatedFields(): array;

    /**
     * @return array<string, string> source field => folded column
     */
    public static function foldedFields(): array;

    public static function hasSlugs(): bool;
}
