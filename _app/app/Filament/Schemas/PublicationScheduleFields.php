<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\PublicationStatus;
use App\Services\Localization\ShopClock;
use Carbon\CarbonInterface;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * The scheduling field of the page and post forms and the matching hint under the status column (ICR-07).
 */
final class PublicationScheduleFields
{
    public static function publishAt(): DateTimePicker
    {
        return DateTimePicker::make('publish_at')->label(__('content_schedule.publish_at'))->helperText(__('content_schedule.publish_at_hint'))->seconds(false)
            ->visible(static fn (Get $get): bool => self::isDraft($get('status')))
            ->after('now');
    }

    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('status')->label(__('admin_common.status'))->badge()
            ->description(static function (Model $record): ?string {
                $due = $record->getAttribute('publish_at');

                return $due instanceof CarbonInterface ? (string) __('content_schedule.scheduled_for', ['date' => app(ShopClock::class)->panelDateTime($due)]) : null;
            });
    }

    private static function isDraft(mixed $status): bool
    {
        return ($status instanceof PublicationStatus ? $status->value : $status) === PublicationStatus::Draft->value;
    }
}
