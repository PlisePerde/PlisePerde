<?php

declare(strict_types=1);

namespace App\Filament\Tables\Columns;

use App\Services\Localization\LanguageCoverage;
use App\Services\Localization\Locales;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * The active languages a record is not published in, or that wait for a new look after the source changed (multilingual.md
 * section 8). The list query must eager load `translations`.
 */
final class MissingLanguagesColumn
{
    public static function make(): TextColumn
    {
        return TextColumn::make('missing_languages')
            ->label(__('admin_locales.coverage.column'))
            ->state(static fn (Model $record): string => app(LanguageCoverage::class)->summary($record, app(Locales::class)->codes()))
            ->placeholder('—')
            ->wrap();
    }
}
