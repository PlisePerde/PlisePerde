<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionCapacities\Actions;

use App\Exceptions\Production\CapacityWeekException;
use App\Filament\Resources\ProductionCapacities\ProductionCapacityResource;
use App\Filament\Resources\ProductionCapacities\ReplanNotice;
use App\Models\ProductionCapacity;
use App\Services\Localization\ShopClock;
use App\Services\Production\NewCapacityWeek;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Illuminate\Support\Facades\Auth;

/**
 * The whole week in one form instead of fourteen edits (admin-work-calendar.md, AR-03).
 */
final class NewWeekAction
{
    public static function make(): Action
    {
        return Action::make('newWeek')
            ->label(__('order_ops.calendar.new_week'))
            ->visible(static fn (): bool => self::allowed())
            ->schema(static fn (): array => [
                Select::make('capacity_key')->label(__('admin.calendar.capacity_key'))->required()->default(config()->string('production.default_capacity_key'))->options(ProductionCapacityResource::lineOptions()),
                DatePicker::make('valid_from')->label(__('admin.calendar.valid_from'))->required()->minDate(app(ShopClock::class)->today()),
                ...array_map(static fn (int $day): Fieldset => Fieldset::make(__('admin.calendar.weekdays.'.$day))->contained(false)->columns(2)->schema([
                    TextInput::make('units_'.$day)->label(__('admin.calendar.max_units'))->required()->integer()->minValue(0),
                    TextInput::make('area_'.$day)->label(__('admin.calendar.max_area'))->required()->default('0')->rule('regex:/^\d+(\.\d{1,6})?$/')->helperText(__('small_hints.no_area_limit')),
                ]), range(1, 7)),
            ])
            ->action(static function (array $data, Action $action): void {
                abort_unless(self::allowed(), 403);
                $days = [];

                foreach (range(1, 7) as $day) {
                    $days[$day] = ['units' => (int) $data['units_'.$day], 'area_mm2' => ProductionCapacityResource::toSquareMillimetres((string) $data['area_'.$day])];
                }

                try {
                    app(NewCapacityWeek::class)->open((string) $data['capacity_key'], substr((string) $data['valid_from'], 0, 10), $days);
                } catch (CapacityWeekException) {
                    Notification::make()->danger()->title(__('order_ops.calendar.later_rows'))->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__('order_ops.calendar.week_opened'))->send();
                ReplanNotice::send();
            });
    }

    private static function allowed(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('create', ProductionCapacity::class) && $user->can('Update:ProductionCapacity');
    }
}
