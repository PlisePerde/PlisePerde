<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\ReturnRequests\ReturnRequestResource;
use App\Filament\Resources\ServiceRequests\ServiceRequestResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ReturnRequest;
use App\Models\ServiceRequest;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The record lists of the customer page: each row carries its date, a number staff can recognise and, for staff who may open
 * the record, the address of its page. One query per list; the linked models are loaded in one more.
 */
final class CustomerRecordRows
{
    private const int LIMIT = 100;

    /**
     * @return list<array<string, string|null>>
     */
    public static function orders(Customer $customer): array
    {
        $rows = DB::table('orders')->where('user_id', $customer->id)->orderByDesc('id')->limit(self::LIMIT)->get(['id', 'order_number', 'status', 'total_minor', 'currency_code', 'created_at']);
        $urls = self::urls(Order::class, OrderResource::class, $rows);

        return array_values($rows->map(static fn (object $order): array => [
            'number' => (string) $order->order_number, 'date' => self::date($order->created_at), 'url' => $urls[$order->id] ?? null,
            'status' => (string) __('admin.orders.statuses.'.$order->status),
            'total' => Auth::user()?->can('view_prices') ? app(MoneyFormatter::class)->formatMinor((int) $order->total_minor, (string) $order->currency_code, app()->getLocale()) : '—',
        ])->all());
    }

    /**
     * @return list<array<string, string|null>>
     */
    public static function returns(Customer $customer): array
    {
        $rows = DB::table('returns as r')->join('orders as o', 'o.id', '=', 'r.order_id')->where('r.user_id', $customer->id)->orderByDesc('r.id')->limit(self::LIMIT)->get(['r.id', 'r.status', 'r.reason_code', 'r.requested_at', 'o.order_number']);
        $urls = self::urls(ReturnRequest::class, ReturnRequestResource::class, $rows);

        return array_values($rows->map(static fn (object $return): array => [
            'number' => (string) $return->order_number, 'date' => self::date($return->requested_at), 'url' => $urls[$return->id] ?? null,
            'status' => (string) __('customer.returns.statuses.'.$return->status), 'reason' => (string) __('customer.returns.reasons.'.$return->reason_code),
        ])->all());
    }

    /**
     * @return list<array<string, string|null>>
     */
    public static function serviceRequests(Customer $customer): array
    {
        $rows = DB::table('service_requests as s')->leftJoin('orders as o', 'o.id', '=', 's.order_id')->where('s.user_id', $customer->id)->orderByDesc('s.id')->limit(self::LIMIT)->get(['s.id', 's.status', 's.fault_type_key', 's.created_at', 'o.order_number']);
        $urls = self::urls(ServiceRequest::class, ServiceRequestResource::class, $rows);

        return array_values($rows->map(static fn (object $request): array => [
            'number' => (string) ($request->order_number ?? '—'), 'date' => self::date($request->created_at), 'url' => $urls[$request->id] ?? null,
            'status' => (string) __('customer.service.statuses.'.$request->status), 'fault' => (string) __('customer.service.faults.'.$request->fault_type_key),
        ])->all());
    }

    private static function date(?string $moment): string
    {
        return $moment === null ? '—' : app(ShopClock::class)->panelDateTime($moment.' UTC');
    }

    /**
     * @param  class-string<Model>  $model
     * @param  class-string<resource>  $resource
     * @param  Collection<int, \stdClass>  $rows
     * @return array<int, string>
     */
    private static function urls(string $model, string $resource, Collection $rows): array
    {
        $urls = [];

        foreach ($model::query()->whereKey($rows->pluck('id')->all())->get() as $record) {
            if ($resource::canView($record)) {
                $urls[(int) $record->getKey()] = $resource::getUrl('view', ['record' => $record]);
            }
        }

        return $urls;
    }
}
