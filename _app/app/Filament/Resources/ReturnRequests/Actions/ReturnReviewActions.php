<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Actions;

use App\Enums\MaterialUnit;
use App\Enums\ReturnFileKind;
use App\Enums\ReturnServiceDecision;
use App\Enums\ReturnStatus;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\MissingPrerequisite;
use App\Models\Material;
use App\Models\ReturnRequest;
use App\Services\Localization\ShopClock;
use App\Services\Returns\ReturnFiles;
use App\Services\Returns\ReturnInspection;
use App\Services\Returns\ReturnPickup;
use App\Services\Returns\ReturnReview;
use App\Services\Returns\ReturnSalvage;
use App\Services\Returns\ReturnServiceLines;
use App\Services\Returns\ReturnShares;
use App\Services\Returns\ReturnShipmentProof;
use App\Services\Returns\ReturnShipmentWait;
use App\Services\Returns\ReturnShippingTerms;
use App\Services\Services\AppointmentSettings;
use App\Settings\SecuritySettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

/**
 * Review, shipping, inspection and service steps of a return (docs/06-panels/blueprints/admin-return-request.md §6).
 */
final class ReturnReviewActions
{
    /** action => [from statuses, target status, note required, permissions] */
    private const array STEPS = [
        'review' => [['requested', 'info_requested'], 'under_review', false, [ReturnActionGuard::DECIDE]],
        'requestInfo' => [['under_review'], 'info_requested', true, [ReturnActionGuard::DECIDE]],
        'approve' => [['under_review'], 'approved', false, [ReturnActionGuard::DECIDE]],
        'reject' => [['under_review'], 'rejected', true, [ReturnActionGuard::DECIDE]],
        'awaitShipment' => [['approved'], 'awaiting_shipment', false, [ReturnActionGuard::DECIDE]],
        // The employee who physically checks the parcel marks it received (IAD-49).
        'markReceived' => [['awaiting_shipment'], 'received', false, [ReturnActionGuard::DECIDE, ReturnActionGuard::INSPECT]],
        'close' => [['inspected', 'refunded', 'exchanged', 'rejected', 'cancelled_by_customer'], 'closed', false, [ReturnActionGuard::DECIDE, ReturnActionGuard::REFUND]],
    ];

    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [...self::steps(), self::skipPickup(), self::recordShipmentProof(), self::shippingTerms(), self::inspect(), self::salvage(), self::serviceDecision(), self::schedulePickup(), self::closeNoShipment()];
    }

    /**
     * @return list<Action>
     */
    private static function steps(): array
    {
        $actions = [];

        foreach (self::STEPS as $name => [$from, $to, $needsNote, $permissions]) {
            $actions[] = Action::make($name)
                ->label(__('admin.returns.actions.'.Str::snake($name)))
                ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ...$permissions) && in_array($record->status, $from, true))
                ->modalDescription(static fn (ReturnRequest $record): ?string => $name === 'approve' && Auth::user()?->can('view_prices') ? (string) __('returns_admin.approve_preview', ['amount' => ReturnAmounts::due($record)]) : null)
                ->requiresConfirmation(in_array($name, ['approve', 'close'], true))
                ->schema([
                    ...($needsNote ? [Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)] : []),
                    ...($name === 'awaitShipment' ? [TextInput::make('shipping_code')->label(__('returns_admin.carrier_code'))->helperText(__('returns_admin.carrier_code_help'))->maxLength(64)->unique('returns', 'return_shipping_code', ignoreRecord: true)] : []),
                ])
                ->action(static function (ReturnRequest $record, array $data) use ($to, $needsNote, $permissions): void {
                    $actor = ReturnActionGuard::actor($record, ...$permissions);
                    ReturnActionGuard::run(static fn () => app(ReturnReview::class)->move($record->public_id, $to, $actor->id, $needsNote ? (string) $data['note'] : null, carrierCode: $data['shipping_code'] ?? null));
                });
        }

        return $actions;
    }

    private static function skipPickup(): Action
    {
        return Action::make('skipPickup')
            ->label(__('admin.returns.actions.skip_pickup'))
            ->visible(static fn (ReturnRequest $record): bool => $record->status === 'approved' && ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && (bool) Auth::user()?->can('resolve_return_without_pickup'))
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                abort_unless($actor->can('resolve_return_without_pickup'), 403);
                ReturnActionGuard::run(static fn () => app(ReturnReview::class)->move($record->public_id, 'received', $actor->id, (string) $data['note'], true));
            });
    }

    /**
     * Received parcels, and parcels refunded on proof of shipment that still have a line to inspect.
     */
    private static function mayInspect(ReturnRequest $record): bool
    {
        if ($record->status === ReturnStatus::Received->value) {
            return true;
        }

        return $record->shipment_proof_at !== null && in_array($record->status, [ReturnStatus::RefundPending->value, ReturnStatus::Refunded->value, ReturnStatus::Closed->value], true) && self::uninspected($record)->isNotEmpty();
    }

    private static function recordShipmentProof(): Action
    {
        return Action::make('recordShipmentProof')
            ->label(__('consumer_rights_admin.record_proof'))
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && app(ReturnShipmentProof::class)->mayRecord((object) $record->getAttributes()))
            ->schema([TextInput::make('reference')->label(__('consumer_rights_admin.proof_reference'))->helperText(__('consumer_rights_admin.proof_help'))->required()->maxLength(128)])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                ReturnActionGuard::run(static fn () => app(ReturnShipmentProof::class)->record($record->public_id, (string) $data['reference'], $actor->id), (string) __('consumer_rights_admin.proof_recorded'));
            });
    }

    private static function shippingTerms(): Action
    {
        return Action::make('shippingTerms')
            ->label(__('returns_admin.shipping_terms'))
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && app(ReturnShippingTerms::class)->isOpen($record->status))
            ->fillForm(static fn (ReturnRequest $record): array => ['return_shipping_payer' => $record->return_shipping_payer, 'refund_outbound_shipping' => app(ReturnShares::class)->outboundDecision((object) $record->getAttributes())])
            ->schema([
                Select::make('return_shipping_payer')->label(__('returns_admin.payer'))->required()->options(['seller' => __('returns_admin.payers.seller'), 'customer' => __('returns_admin.payers.customer')]),
                Toggle::make('refund_outbound_shipping')->label(__('returns_admin.refund_outbound')),
                Textarea::make('note')->label(__('returns_admin.terms_note'))->required()->maxLength(500),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                ReturnActionGuard::run(static fn () => app(ReturnShippingTerms::class)->set($record->public_id, (string) $data['return_shipping_payer'], (bool) $data['refund_outbound_shipping'], (string) $data['note'], $actor));
            });
    }

    private static function inspect(): Action
    {
        return Action::make('inspect')
            ->label(__('admin.returns.actions.inspect'))
            ->visible(static fn (ReturnRequest $record): bool => self::mayInspect($record) && ReturnActionGuard::may($record, ReturnActionGuard::INSPECT))
            // Every line that still waits is asked in one window.
            ->fillForm(static fn (ReturnRequest $record): array => ['lines' => self::uninspected($record)->map(static fn (stdClass $line): array => ['item_id' => (int) $line->id, 'product' => (string) $line->product_title_snapshot, 'result' => null])->values()->all()])
            ->schema([
                Repeater::make('lines')->label(__('returns_admin.lines'))->hiddenLabel()->addable(false)->deletable(false)->reorderable(false)->columns(2)
                    ->schema([
                        Hidden::make('item_id'),
                        TextInput::make('product')->label(__('admin.orders.product'))->disabled(),
                        Select::make('result')->label(__('admin.returns.inspection'))->required()->options(static fn (ReturnRequest $record, Get $get): array => self::results($record, (int) $get('item_id'))),
                        TextInput::make('inspected_width_mm')->label(__('returns_admin.inspected_width'))->integer()->minValue(1)->requiredWith('inspected_height_mm')->suffix('mm'),
                        TextInput::make('inspected_height_mm')->label(__('returns_admin.inspected_height'))->integer()->minValue(1)->requiredWith('inspected_width_mm')->suffix('mm'),
                        Textarea::make('line_note')->label(__('returns_admin.line_note'))->rows(2)->maxLength(500),
                        FileUpload::make('photo')->label(__('returns_admin.line_photo'))->disk('local')->directory('returns/tmp')->visibility('private')
                            ->acceptedFileTypes(app(ReturnFiles::class)->acceptedMimes(ReturnFileKind::Photo))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                    ]),
                Textarea::make('note')->label(__('admin.orders.note'))->maxLength(500),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::INSPECT);
                $note = trim((string) ($data['note'] ?? ''));
                $waiting = self::uninspected($record)->map(static fn (stdClass $line): int => (int) $line->id)->all();

                ReturnActionGuard::run(static function () use ($record, $data, $actor, $note, $waiting): void {
                    foreach ((array) $data['lines'] as $line) {
                        // Only lines that are really waiting on this return are taken from what the browser sent.
                        if (in_array((int) $line['item_id'], $waiting, true)) {
                            $photo = Arr::first(Arr::wrap($line['photo'] ?? null));
                            app(ReturnInspection::class)->inspectLine($record->public_id, (int) $line['item_id'], (string) $line['result'], $actor->id, $note === '' ? null : $note, isset($line['line_note']) ? (string) $line['line_note'] : null, is_string($photo) ? $photo : null, self::size($line['inspected_width_mm'] ?? null), self::size($line['inspected_height_mm'] ?? null));
                        }
                    }
                });
            });
    }

    private static function size(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private static function salvage(): Action
    {
        $action = Action::make('salvageMaterial')
            ->label(__('returns_admin.salvage'))
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::INSPECT) && (bool) Auth::user()?->can('adjust_stock') && app(ReturnSalvage::class)->candidates($record->id) !== []);

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material(), [
            Select::make('item_id')->label(__('admin.orders.product'))->required()->options(static fn (ReturnRequest $record): array => app(ReturnSalvage::class)->candidates($record->id)),
            Select::make('material_id')->label(__('admin.materials.name'))->required()->live()->searchable()->options(static fn (): array => Material::query()->where('is_active', true)->orderBy('code_key')->limit(200)->get()->mapWithKeys(static fn (Material $material): array => [$material->id => $material->code_key.' · '.$material->name])->all()),
            QuantityInput::base(TextInput::make('quantity')->label(__('admin.materials.quantity'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => QuantityInput::ofMaterial($get('material_id'))),
            Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
            // Made when the modal opens, so a double submit repeats the same key and the ledger applies it once.
            Hidden::make('request_key')->default(static fn (): string => (string) Str::ulid())->required(),
        ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::INSPECT);
                abort_unless($actor->can('adjust_stock'), 403);
                ReturnActionGuard::run(static fn () => app(ReturnSalvage::class)->record($record->id, (int) $data['item_id'], Material::query()->findOrFail((int) $data['material_id']), (int) $data['quantity'], (string) $data['note'], $actor->id, (string) $data['request_key']));
            });
    }

    private static function serviceDecision(): Action
    {
        return Action::make('serviceDecision')
            ->label(__('returns_admin.service_decision'))
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && app(ReturnServiceLines::class)->undecided($record->public_id) !== [])
            ->modalDescription(static fn (ReturnRequest $record): string => (string) __(app(ReturnServiceLines::class)->wasPerformed($record->order_id) ? 'returns_admin.service_performed' : 'returns_admin.service_not_performed'))
            ->schema([
                Select::make('item_id')->label(__('admin.orders.product'))->required()->options(static fn (ReturnRequest $record): array => app(ReturnServiceLines::class)->undecided($record->public_id)),
                Select::make('decision')->label(__('returns_admin.decision'))->required()->options(static fn (ReturnRequest $record): array => app(ReturnServiceLines::class)->wasPerformed($record->order_id)
                    ? ['refund' => __('returns_admin.decisions.refund'), 'keep' => __('returns_admin.decisions.keep')]
                    : ['refund' => __('returns_admin.decisions.refund')]),
                Textarea::make('note')->label(__('admin.orders.note'))->required(static fn (ReturnRequest $record): bool => app(ReturnServiceLines::class)->wasPerformed($record->order_id))->maxLength(500),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                ReturnActionGuard::run(static fn () => app(ReturnServiceLines::class)->decide($record->public_id, (int) $data['item_id'], ReturnServiceDecision::from((string) $data['decision']), $data['note'] ?? null, $actor->id));
            });
    }

    private static function schedulePickup(): Action
    {
        return Action::make('schedulePickup')
            ->label(__('returns_admin.schedule_pickup'))
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && app(ReturnPickup::class)->isOpen($record->public_id))
            ->schema([
                DatePicker::make('preferred_date')->label(__('returns_admin.pickup_date'))->required()->minDate(static fn (): CarbonImmutable => app(ShopClock::class)->now()->addDays(app(AppointmentSettings::class)->leadDays())->startOfDay()),
                Select::make('preferred_slot')->label(__('returns_admin.pickup_slot'))->required()->options(static fn (): array => collect(array_keys(config()->array('appointments.slot_start_hour')))->mapWithKeys(static fn (string $slot): array => [$slot => (string) __('store.appointment.slots.'.$slot)])->all()),
            ])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                ReturnActionGuard::run(static fn () => app(ReturnPickup::class)->book($record->public_id, (string) $data['preferred_date'], (string) $data['preferred_slot'], $actor->id), (string) __('returns_admin.pickup_booked'));
            });
    }

    private static function closeNoShipment(): Action
    {
        return Action::make('closeNoShipment')
            ->label(__('returns_admin.close_no_shipment'))
            ->color('danger')
            ->visible(static fn (ReturnRequest $record): bool => ReturnActionGuard::may($record, ReturnActionGuard::DECIDE) && app(ReturnShipmentWait::class)->mayClose((object) $record->getAttributes()))
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
            ->action(static function (ReturnRequest $record, array $data): void {
                $actor = ReturnActionGuard::actor($record, ReturnActionGuard::DECIDE);
                ReturnActionGuard::run(static fn () => app(ReturnShipmentWait::class)->close($record->public_id, (string) $data['note'], $actor->id));
            });
    }

    /**
     * @return Collection<int, stdClass>
     */
    private static function uninspected(ReturnRequest $record): Collection
    {
        return DB::table('return_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->where('ri.return_id', $record->id)->whereNull('ri.inspection_result')->get(['oi.id', 'oi.product_title_snapshot']);
    }

    /**
     * A made-to-measure line never becomes resellable (IAD-53).
     *
     * @return array<string, string>
     */
    private static function results(ReturnRequest $record, int $itemId): array
    {
        $results = ['resellable' => (string) __('admin.returns.results.resellable'), 'defective' => (string) __('admin.returns.results.defective'), 'scrap' => (string) __('admin.returns.results.scrap')];

        if (DB::table('order_items')->where('order_id', $record->order_id)->where('id', $itemId)->value('item_kind') === 'made_to_measure') {
            unset($results['resellable']);
        }

        return $results;
    }
}
