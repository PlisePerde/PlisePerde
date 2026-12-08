<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\RecordMemo;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Services\Returns\ReturnDeliveryAge;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Whom the return belongs to and how long ago the goods were delivered (docs/06-panels/blueprints/admin-return-request.md,
 * P-05). Contact details are personal data.
 */
final class ReturnCustomerSection
{
    public static function make(): Section
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return Section::make(__('admin.orders.customer'))->columns(3)->schema([
            TextEntry::make('customer_name')->label(__('panel_columns.order_contact_name'))->visible($personal)->placeholder('—')
                ->state(static fn (ReturnRequest $record): ?string => self::contact($record) instanceof stdClass ? trim(self::contact($record)->first_name.' '.self::contact($record)->last_name) : null),
            TextEntry::make('customer_email')->label(__('panel_columns.order_contact_email'))->visible($personal)->placeholder('—')->copyable()
                ->state(static fn (ReturnRequest $record): ?string => self::contact($record)?->email),
            TextEntry::make('customer_phone')->label(__('panel_columns.order_contact_phone'))->visible($personal)->placeholder('—')->copyable()
                ->state(static fn (ReturnRequest $record): ?string => self::contact($record)?->phone),
            TextEntry::make('order_link')->label(__('admin.orders.number'))
                ->state(static fn (ReturnRequest $record): ?string => self::order($record)?->order_number)
                ->url(static function (ReturnRequest $record): ?string {
                    $order = self::order($record);

                    return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
                }),
            TextEntry::make('since_delivery')->label(__('order_ops.cod.since_delivery'))->placeholder('—')
                ->state(static fn (ReturnRequest $record): ?string => app(ReturnDeliveryAge::class)->label($record->order_id)),
        ]);
    }

    private static function order(ReturnRequest $record): ?Order
    {
        return app(RecordMemo::class)->remember($record, 'order', static fn (): ?Order => Order::query()->find($record->order_id));
    }

    private static function contact(ReturnRequest $record): ?stdClass
    {
        /** @var stdClass|null $contact */
        $contact = app(RecordMemo::class)->remember($record, 'contact', static fn (): ?object => DB::table('order_contacts')->where('order_id', $record->order_id)->first(['first_name', 'last_name', 'email', 'phone']));

        return $contact;
    }
}
