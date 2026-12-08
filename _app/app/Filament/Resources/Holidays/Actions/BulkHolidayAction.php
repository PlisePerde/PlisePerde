<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Actions;

use App\Exceptions\Production\HolidayEntryException;
use App\Models\Holiday;
use App\Services\Production\HolidayBulkEntry;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;

/**
 * Enters many holidays at once, optionally starting from the days of an earlier year (admin-work-calendar.md, AN-02).
 */
final class BulkHolidayAction
{
    public static function make(): Action
    {
        return Action::make('bulkEntry')
            ->label(__('order_ops.calendar.bulk'))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('create', Holiday::class))
            ->schema([
                TextInput::make('copy_year')->label(__('order_ops.calendar.copy_year'))->helperText(__('order_ops.calendar.copy_hint'))->integer()->live(onBlur: true)->dehydrated(false)
                    ->afterStateUpdated(static function (mixed $state, Set $set): void {
                        if (is_numeric($state)) {
                            $set('lines', app(HolidayBulkEntry::class)->copyOf((int) $state));
                        }
                    }),
                Textarea::make('lines')->label(__('order_ops.calendar.lines'))->helperText(__('order_ops.calendar.lines_hint'))->required()->rows(14),
                Checkbox::make('verified')->label(__('order_ops.calendar.verified'))->accepted()->dehydrated(false),
            ])
            ->action(static function (array $data, Action $action): void {
                abort_unless((bool) Auth::user()?->can('create', Holiday::class), 403);

                try {
                    $count = app(HolidayBulkEntry::class)->write((string) $data['lines']);
                } catch (HolidayEntryException $exception) {
                    $reasons = array_map(static fn (int $line, string $reason): string => (string) __('order_ops.calendar.errors.'.$reason, ['line' => $line]), array_keys($exception->lines), $exception->lines);
                    Notification::make()->danger()->title(__('order_ops.calendar.refused'))->body($reasons === [] ? (string) __('order_ops.calendar.errors.empty') : implode(' ', $reasons))->persistent()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__('order_ops.calendar.written', ['count' => $count]))->send();
            });
    }
}
