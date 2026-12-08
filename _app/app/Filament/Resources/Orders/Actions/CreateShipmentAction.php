<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Actions;

use App\Data\Shipping\Parcel;
use App\Data\Shipping\ParcelRecord;
use App\Exceptions\Shipping\ShipmentNotAllowedException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Shipments\ShipmentTools;
use App\Filament\Schemas\MinorUnitInput;
use App\Filament\Support\MissingPrerequisite;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\OrderShipments;
use App\Services\Shipping\ShipmentPlanner;
use App\Settings\ShippingSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The packing screen (KRG-24…KRG-26): proposes the next default package, lets staff change its lines and measures, and
 * creates one shipment. With a carrier driver the tracking number and label come from the carrier; otherwise the number is
 * typed by hand. The order is not marked shipped here (KRG-27).
 */
final class CreateShipmentAction
{
    private const string KEY_PREFIX = 'ui:';

    public static function make(ViewOrder $page): Action
    {
        $order = static fn (): Order => $page->orderModel();

        $action = Action::make('createShipment')
            ->label(__('admin_operations.shipment.create'))
            ->visible(static fn (): bool => self::allowed($order()))
            ->fillForm(static fn (): array => self::proposal($order()));

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasCarrier(...), MissingPrerequisite::carrier(), [
            Hidden::make('dispatch_key')->required()->rule('regex:/^'.self::KEY_PREFIX.'[0-9A-Za-z]{26}$/'),
            Select::make('carrier')->label(__('admin.shipments.carrier'))->required()->live()->options(static fn (): array => self::carriers()),
            TextInput::make('tracking_number')->label(__('admin.shipments.tracking'))->maxLength(128)->regex(ShipmentTools::TRACKING_PATTERN)
                ->visible(static fn (Get $get): bool => self::isManual((string) $get('carrier')))
                ->required(static fn (Get $get): bool => self::isManual((string) $get('carrier'))),
            Repeater::make('lines')->label(__('admin_operations.shipment.lines'))->addable(false)->reorderable(false)->minItems(1)->columns(2)->maxItems(config()->integer('panel_limits.purchase_orders.max_lines'))
                ->schema([
                    Hidden::make('item_id')->required(),
                    TextInput::make('title')->label(__('admin.orders.product'))->disabled()->dehydrated(false),
                    TextInput::make('quantity')->label(__('admin.orders.quantity'))->required()->integer()->minValue(1),
                ]),
            Section::make(__('admin_operations.shipment.parcel'))->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('length_mm')->label(__('admin_operations.shipment.length'))->required()->integer()->minValue(1)->maxValue(100000),
                TextInput::make('width_mm')->label(__('admin_operations.shipment.width'))->required()->integer()->minValue(1)->maxValue(100000),
                TextInput::make('height_mm')->label(__('admin_operations.shipment.height'))->required()->integer()->minValue(1)->maxValue(100000),
                TextInput::make('weight_g')->label(__('admin_operations.shipment.weight'))->required()->integer()->minValue(1)->maxValue(1000000),
            ]),
            MinorUnitInput::make('cost_minor')->label(__('admin_operations.shipment.cost'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_costs')),
        ])
            ->action(static function (array $data) use ($page, $order): void {
                $actor = OrderPageAction::authorize($page, self::allowed($order()));
                $carrier = (string) $data['carrier'];
                abort_unless(array_key_exists($carrier, self::carriers()), 422);

                $quantities = [];

                foreach ($data['lines'] as $line) {
                    $quantities[(int) $line['item_id']] = ($quantities[(int) $line['item_id']] ?? 0) + (int) $line['quantity'];
                }

                $divisor = DB::table('shipping_carriers')->where('code_key', $carrier)->value('desi_divisor') ?? app(ShippingSettings::class)->desi_divisor;

                try {
                    app(OrderShipments::class)->create($order(), $carrier, $quantities, (string) ($data['tracking_number'] ?? ''), (string) $data['dispatch_key'], new ParcelRecord(
                        new Parcel((int) $data['length_mm'], (int) $data['width_mm'], (int) $data['height_mm'], (int) $data['weight_g']),
                        (int) $divisor,
                        isset($data['cost_minor']) && $data['cost_minor'] !== '' ? (int) $data['cost_minor'] : null,
                    ), $actor);
                } catch (ShipmentNotAllowedException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $page->forgetOrder();
                Notification::make()->title(__('admin_operations.shipment.created'))->success()->send();
            });
    }

    private static function allowed(Order $order): bool
    {
        return OrderPageAction::allows('change_order_status') && OrderPageAction::allows('Update:Shipment') && (bool) OrderPageAction::actor()?->can('view', $order)
            && OrderPageAction::actor()->can('viewAny', Shipment::class) && OrderPageAction::hasRole(FulfilmentActions::HANDLING_ROLES)
            && app(OrderShipments::class)->isPossible($order);
    }

    private static function isManual(string $carrier): bool
    {
        return $carrier !== '' && app(OrderShipments::class)->needsTrackingNumber($carrier);
    }

    /**
     * @return array<string, string> carrier code => name
     */
    private static function carriers(): array
    {
        return app(OrderShipments::class)->carrierOptions();
    }

    /**
     * @return array<string, mixed>
     */
    private static function proposal(Order $order): array
    {
        $planner = app(ShipmentPlanner::class);
        $remaining = $planner->remaining($order->id);
        $next = $planner->nextPackage($order->id);
        $lines = [];

        foreach ($next['quantities'] as $itemId => $quantity) {
            $lines[] = ['item_id' => $itemId, 'title' => $remaining[$itemId]['line_no'].'. '.$remaining[$itemId]['title'], 'quantity' => $quantity];
        }

        $carrier = $order->getAttribute('carrier_code');

        return [
            'dispatch_key' => self::KEY_PREFIX.Str::ulid(),
            'carrier' => array_key_exists((string) $carrier, self::carriers()) ? (string) $carrier : null,
            'lines' => $lines,
            'length_mm' => $next['parcel']?->lengthMm, 'width_mm' => $next['parcel']?->widthMm, 'height_mm' => $next['parcel']?->heightMm, 'weight_g' => $next['parcel']?->weightG,
        ];
    }
}
