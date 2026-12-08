<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\BankTransferPayment;
use Illuminate\Contracts\Database\Query\Builder as QueryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Whose money a bank movement should be: the buyer's name and, for a company, its title, read from the order's own contact
 * copies. A movement usually carries only that name, so staff search by it (personal data; the screen checks the right).
 */
final class BankTransferPayer
{
    /**
     * Adds the names to the list query as columns, so a page of rows needs no query per row.
     *
     * @param  Builder<BankTransferPayment>  $query
     * @return Builder<BankTransferPayment>
     */
    public static function select(Builder $query): Builder
    {
        return $query->addSelect([
            'bank_transfer_payments.*',
            'payer_first_name' => self::contact('first_name'),
            'payer_last_name' => self::contact('last_name'),
            // One aggregate instead of a sorted pick, so the list keeps reading its order from its index.
            'payer_company' => DB::table('order_addresses')->selectRaw('max(company_name)')->whereColumn('order_addresses.order_id', 'bank_transfer_payments.order_id'),
        ]);
    }

    public static function name(BankTransferPayment $payment): ?string
    {
        $person = trim($payment->getAttribute('payer_first_name').' '.$payment->getAttribute('payer_last_name'));
        $parts = array_filter([$person, (string) $payment->getAttribute('payer_company')], static fn (string $part): bool => $part !== '');

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * Orders whose buyer matches every word of the search in the name or the company title.
     */
    public static function orderIdsMatching(string $search): QueryBuilder
    {
        $query = DB::table('orders')->select('orders.id');

        foreach (array_filter(explode(' ', trim($search))) as $word) {
            $pattern = '%'.addcslashes($word, '%_\\').'%';
            $query->where(static function (QueryContract $match) use ($pattern): void {
                $match->whereExists(static fn (QueryBuilder $contact) => $contact->from('order_contacts')->whereColumn('order_contacts.order_id', 'orders.id')
                    ->where(static fn (QueryBuilder $name) => $name->whereLike('first_name', $pattern)->orWhereLike('last_name', $pattern)))
                    ->orWhereExists(static fn (QueryBuilder $address) => $address->from('order_addresses')->whereColumn('order_addresses.order_id', 'orders.id')->whereLike('company_name', $pattern));
            });
        }

        return $query;
    }

    private static function contact(string $column): QueryBuilder
    {
        // An order has one contact row (uq_order_contacts_order).
        return DB::table('order_contacts')->select($column)->whereColumn('order_contacts.order_id', 'bank_transfer_payments.order_id')->limit(1);
    }
}
