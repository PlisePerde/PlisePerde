<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Services\Routing\CustomerPanelPaths;
use Carbon\Translator;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Table;

/**
 * Applies config/regional.php once, so no screen carries its own date pattern or time zone.
 */
final class RegionalFormats
{
    public function register(): void
    {
        Translator::get(config()->string('regional.locale'))->setTranslations(['formats' => config()->array('regional.iso_formats')]);

        FilamentTimezone::set(config()->string('regional.timezone'));

        // Read when a screen asks, so the member panel of another language writes its own patterns (ADR-0754); every other screen keeps the standard.
        $date = static fn (): string => self::pattern('date_format');
        $time = static fn (): string => self::pattern('time_format');
        $dateTime = static fn (): string => self::pattern('date_time_format');

        Schema::configureUsing(static fn (Schema $schema): Schema => $schema->defaultDateDisplayFormat($date)->defaultTimeDisplayFormat($time)->defaultDateTimeDisplayFormat($dateTime));
        Table::configureUsing(static fn (Table $table): Table => $table->defaultDateDisplayFormat($date)->defaultTimeDisplayFormat($time)->defaultDateTimeDisplayFormat($dateTime));

        // Filament applies the parent class first, so the date and time pickers narrow what the date-time picker sets.
        DateTimePicker::configureUsing(static fn (DateTimePicker $picker): DateTimePicker => $picker->native(false)->seconds(false)->weekStartsOnMonday()->displayFormat($dateTime));
        DatePicker::configureUsing(static fn (DatePicker $picker): DatePicker => $picker->displayFormat($date));
        // A time of day on its own (opening hours, cut-off) is not a moment: Filament would shift it by the zone offset.
        TimePicker::configureUsing(static fn (TimePicker $picker): TimePicker => $picker->displayFormat($time)->timezone(config()->string('app.timezone')));
    }

    private static function pattern(string $key): string
    {
        $memberPanel = CustomerPanelPaths::isPanelId(Filament::getCurrentPanel()?->getId());
        $localized = $memberPanel ? config()->array('regional.localized_formats')[app()->getLocale()][$key] ?? null : null;

        return is_string($localized) ? $localized : config()->string('regional.'.$key);
    }
}
