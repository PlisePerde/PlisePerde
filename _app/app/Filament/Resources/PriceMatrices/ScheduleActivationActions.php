<?php

declare(strict_types=1);

namespace App\Filament\Resources\PriceMatrices;

use App\Enums\PriceMatrixStatus;
use App\Models\PriceMatrix;
use App\Models\User;
use App\Services\Pricing\ScheduledPriceActivation;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * "Put in force later" and "drop the plan" on a draft price table (AH-05, docs/06-panels/blueprints/admin-security-staff-visits-2026-11-30.md).
 * Both need the same right as activating by hand, checked again when the action runs.
 */
final class ScheduleActivationActions
{
    /**
     * @param  Closure(PriceMatrix): bool  $mayEdit
     * @return list<Action>
     */
    public static function all(Closure $mayEdit): array
    {
        $draft = static fn (PriceMatrix $record): bool => $record->status === PriceMatrixStatus::Draft && $mayEdit($record);

        return [
            Action::make('scheduleActivation')->label(__('price_activation_schedule.action'))->icon(Heroicon::OutlinedClock)->color('gray')
                ->visible($draft)
                ->modalDescription(static fn (PriceMatrix $record): string => PriceTableReading::activationSummary($record).' '.__('price_activation_schedule.hint'))
                ->schema([
                    DateTimePicker::make('activate_at')->label(__('price_activation_schedule.when'))->required()->seconds(false)
                        ->timezone(static fn (): string => app(GeneralSettings::class)->timezone)->minDate(static fn (): CarbonInterface => now()),
                ])
                ->action(static function (PriceMatrix $record, array $data) use ($draft): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $draft($record), 403);
                    $done = app(ScheduledPriceActivation::class)->schedule($record, CarbonImmutable::parse((string) $data['activate_at'], 'UTC'), $actor);
                    $notification = Notification::make()->title(__($done ? 'price_activation_schedule.scheduled' : 'price_activation_schedule.past'));
                    ($done ? $notification->success() : $notification->danger())->send();
                }),
            Action::make('cancelSchedule')->label(__('price_activation_schedule.cancel'))->color('gray')->requiresConfirmation()
                ->visible(static fn (PriceMatrix $record): bool => $record->activate_at !== null && $draft($record))
                ->action(static function (PriceMatrix $record) use ($draft): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $draft($record), 403);
                    app(ScheduledPriceActivation::class)->cancel($record, $actor);
                    Notification::make()->success()->title(__('price_activation_schedule.cancelled'))->send();
                }),
        ];
    }
}
