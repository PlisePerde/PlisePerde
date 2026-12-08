<?php

declare(strict_types=1);

namespace App\Filament\Resources\CashOnDelivery;

use App\Enums\OrderAddressKind;
use App\Filament\Support\PhoneSearch;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Who to call to confirm a cash on delivery order: name, phone and district from the order's own copies. Only added for
 * staff who may see personal data.
 */
final class CashOnDeliveryContacts
{
    /**
     * @param  Builder<Order>  $query
     */
    public static function select(Builder $query): void
    {
        $contact = static fn (): QueryBuilder => DB::table('order_contacts')->whereColumn('order_contacts.order_id', 'orders.id')->limit(1);
        $name = DB::connection()->getDriverName() === 'sqlite' ? "first_name || ' ' || last_name" : "concat(first_name, ' ', last_name)";

        $query->addSelect([
            'customer_name' => $contact()->selectRaw($name),
            'customer_phone' => $contact()->select('phone'),
            'customer_district' => DB::table('order_addresses')->selectRaw('max(district_name)')->whereColumn('order_addresses.order_id', 'orders.id')->where('kind', OrderAddressKind::Shipping->value),
        ]);
    }

    /**
     * A typed phone number matches by its digits; anything else matches every word against the first or last name.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public static function search(Builder $query, string $search): Builder
    {
        $digits = PhoneSearch::digits($search);
        $matches = DB::table('order_contacts')->select('order_id');

        if ($digits !== null) {
            $matches->whereLike('phone', '%'.$digits.'%');
        } else {
            foreach (array_filter(explode(' ', trim($search))) as $word) {
                $pattern = '%'.addcslashes($word, '%_\\').'%';
                $matches->where(static fn (QueryBuilder $name): QueryBuilder => $name->whereLike('first_name', $pattern)->orWhereLike('last_name', $pattern));
            }
        }

        $query->getQuery()->whereIn('orders.id', $matches);

        return $query;
    }
}
