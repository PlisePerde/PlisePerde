<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductionJobs\Actions;

use App\Enums\MaterialUnit;
use App\Enums\ProductionJobStatus;
use App\Exceptions\Production\ProductionJobException;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\MissingPrerequisite;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Production\JobReplanner;
use App\Services\Production\ProductionWaste;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Waste, replanning and priority of a production job (docs/06-panels/blueprints/admin-inventory-production-shipping.md).
 */
final class WorkshopActions
{
    private const array PLANNABLE = [ProductionJobStatus::Queued, ProductionJobStatus::Scheduled, ProductionJobStatus::Rework];

    private const array WASTE_STATES = [ProductionJobStatus::InProgress, ProductionJobStatus::Done, ProductionJobStatus::Rework];

    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::recordWaste(), self::replan(), self::prioritize()];
    }

    private static function recordWaste(): Action
    {
        $action = Action::make('recordWaste')
            ->label(__('admin_operations.production.record_waste'))
            ->color('gray')
            ->visible(static fn (ProductionJob $record): bool => in_array($record->status, self::WASTE_STATES, true) && self::mayWork($record))
            ->fillForm(static fn (): array => ['request_key' => (string) Str::ulid()]);

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material(), [
            Hidden::make('request_key')->required()->ulid(),
            Select::make('material_id')->label(__('admin.materials.code'))->required()->searchable()->live()
                ->afterStateUpdated(static fn (Set $set): mixed => $set('lot_id', null))
                ->options(static fn (): array => DB::table('materials')->where('is_active', true)->orderBy('code_key')->get(['id', 'code_key', 'name'])->mapWithKeys(static fn (stdClass $row): array => [(int) $row->id => $row->code_key.' · '.$row->name])->all())
                ->exists('materials', 'id'),
            Select::make('lot_id')->label(__('admin.purchasing.lot_code'))
                ->options(static fn (Get $get): array => DB::table('material_lots')->where('material_id', (int) $get('material_id'))->where('on_hand_qty', '>', 0)->orderBy('lot_code')->get(['id', 'lot_code', 'on_hand_qty', 'material_id'])
                    ->mapWithKeys(static fn (stdClass $lot): array => [(int) $lot->id => $lot->lot_code.' · '.MaterialQuantity::format((int) $lot->on_hand_qty, (string) DB::table('materials')->where('id', $lot->material_id)->value('unit'))])->all()),
            QuantityInput::base(TextInput::make('quantity')->label(__('admin.materials.quantity'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => QuantityInput::ofMaterial($get('material_id'))),
            Textarea::make('reason')->label(__('admin_operations.production.waste_reason'))->required()->maxLength(500),
        ])
            ->action(static function (ProductionJob $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayWork($record), 403);

                self::run(static fn () => app(ProductionWaste::class)->record($record->public_id, (int) $data['material_id'], (int) $data['quantity'], (string) $data['reason'], (string) $data['request_key'], filled($data['lot_id'] ?? null) ? (int) $data['lot_id'] : null, $actor->id), 'waste_recorded');
            });
    }

    private static function replan(): Action
    {
        return Action::make('replan')
            ->label(__('admin_operations.production.replan'))
            ->color('gray')
            ->requiresConfirmation()
            ->visible(static fn (ProductionJob $record): bool => in_array($record->status, self::PLANNABLE, true) && self::mayWork($record))
            ->action(static function (ProductionJob $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayWork($record), 403);

                try {
                    $day = app(JobReplanner::class)->replan($record->public_id, $actor->id, 'replanned');
                } catch (ProductionJobException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('admin_operations.production.replanned', ['date' => CarbonImmutable::parse($day)->format(config()->string('regional.date_format'))]))->success()->send();
            });
    }

    private static function prioritize(): Action
    {
        return Action::make('prioritize')
            ->label(__('admin_operations.production.prioritize'))
            ->color('warning')
            ->visible(static fn (ProductionJob $record): bool => in_array($record->status, self::PLANNABLE, true) && self::mayPrioritize($record))
            ->schema([Textarea::make('reason')->label(__('admin.orders.note'))->required()->maxLength(400)])
            ->action(static function (ProductionJob $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayPrioritize($record), 403);

                self::run(static fn () => app(JobReplanner::class)->prioritize($record->public_id, $actor->id, (string) $data['reason']), 'prioritized');
            });
    }

    /**
     * @param  Closure(): mixed  $step
     */
    private static function run(Closure $step, string $done): void
    {
        try {
            $step();
        } catch (ProductionJobException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('admin_operations.production.'.$done))->success()->send();
    }

    private static function mayWork(ProductionJob $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('change_order_status') && $user->can('update', $record);
    }

    private static function mayPrioritize(ProductionJob $record): bool
    {
        return self::mayWork($record) && (bool) Auth::user()?->can('manage_production_plan');
    }
}
