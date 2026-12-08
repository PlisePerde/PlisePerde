<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderAddressKind;
use App\Filament\Support\RecordMemo;
use App\Models\Order;
use App\Services\Orders\DeliveryAddress;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Who bought, where it goes and who the invoice is made out to (docs/06-panels/blueprints/admin-order.md, M-08). All of it
 * is personal data and is not rendered for viewers without that permission.
 */
final class OrderCustomerSection
{
    public static function make(): Section
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return Section::make(__('admin.orders.customer'))->columns(['default' => 1, 'md' => 2])->schema([
            TextEntry::make('contact_name')->label(__('panel_columns.order_contact_name'))->visible($personal)
                ->state(static fn (Order $record): string => self::contact($record, 'name')),
            TextEntry::make('contact_email')->label(__('panel_columns.order_contact_email'))->visible($personal)->copyable()
                ->state(static fn (Order $record): string => self::contact($record, 'email'))
                ->url(static fn (Order $record): ?string => self::contact($record, 'email') === '—' ? null : 'mailto:'.self::contact($record, 'email')),
            TextEntry::make('contact_phone')->label(__('panel_columns.order_contact_phone'))->visible($personal)->copyable()
                ->state(static fn (Order $record): string => self::contact($record, 'phone'))
                ->url(static fn (Order $record): ?string => self::contact($record, 'phone') === '—' ? null : 'tel:'.preg_replace('/[^0-9+]/', '', self::contact($record, 'phone'))),
            TextEntry::make('address')->label(__('panel_columns.order_shipping_address'))->visible($personal)->listWithLineBreaks()->copyable()->copyableState(static fn (Order $record): string => implode("\n", self::shipping($record)))
                ->state(static fn (Order $record): array => self::shipping($record)),
            TextEntry::make('billing_address')->label(__('order_ops.customer.billing'))->visible($personal)->listWithLineBreaks()->placeholder('—')
                ->state(static fn (Order $record): array => self::billing($record)),
            TextEntry::make('hidden')->hiddenLabel()->state(__('admin.orders.hidden_customer'))->color('gray')
                ->visible(static fn (): bool => ! Auth::user()?->can('view_personal_data')),
        ]);
    }

    private static function contact(Order $order, string $field): string
    {
        /** @var stdClass|null $contact */
        $contact = app(RecordMemo::class)->remember($order, 'contact', static fn (): ?object => DB::table('order_contacts')->where('order_id', $order->id)->first());

        if ($contact === null) {
            return '—';
        }

        $value = $field === 'name' ? trim($contact->first_name.' '.$contact->last_name) : $contact->{$field};

        return $value === null || $value === '' ? '—' : (string) $value;
    }

    /**
     * The address as it is delivered to today, corrections included.
     *
     * @return list<string>
     */
    private static function shipping(Order $order): array
    {
        $addresses = app(DeliveryAddress::class);
        $address = $addresses->of($order->id);

        if ($address === null) {
            return ['—'];
        }

        $lines = self::lines($address);

        return $addresses->isCorrected($order->id) ? [...$lines, (string) __('consumer_rights_admin.address.corrected')] : $lines;
    }

    /**
     * @return list<string>
     */
    private static function billing(Order $order): array
    {
        $address = DB::table('order_addresses')->where('order_id', $order->id)->where('kind', OrderAddressKind::Billing->value)->first();

        if ($address === null) {
            return [];
        }

        $tax = trim(($address->tax_office ?? '').' '.($address->tax_number ?? ''));

        return $tax === '' ? self::lines($address) : [...self::lines($address), __('order_ops.customer.tax', ['value' => $tax])];
    }

    /**
     * @return list<string>
     */
    private static function lines(stdClass $address): array
    {
        return array_values(array_filter(array_map(static fn (mixed $line): string => trim((string) $line), [
            trim($address->first_name.' '.$address->last_name),
            $address->company_name ?? null,
            $address->neighbourhood_name ?? null,
            $address->address_line1,
            $address->address_line2 ?? null,
            trim(($address->postal_code ?? '').' '.$address->district_name.' / '.$address->province_name),
            ($address->directions ?? null) === null || $address->directions === '' ? null : __('order_ops.customer.directions', ['value' => $address->directions]),
            $address->phone ?? null,
        ]), static fn (string $line): bool => $line !== ''));
    }
}
