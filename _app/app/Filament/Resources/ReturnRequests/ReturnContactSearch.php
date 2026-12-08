<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests;

use App\Models\ReturnRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The buyer of a return's order: the name read beside each row and the search by that name.
 */
final class ReturnContactSearch
{
    public static function nameSubSelect(): QueryBuilder
    {
        $name = DB::connection()->getDriverName() === 'sqlite' ? "first_name || ' ' || last_name" : "concat(first_name, ' ', last_name)";

        return DB::table('order_contacts')->selectRaw($name)->whereColumn('order_contacts.order_id', 'returns.order_id')->limit(1);
    }

    /**
     * Every typed word must be in the first or the last name.
     *
     * @param  Builder<ReturnRequest>  $query
     * @return Builder<ReturnRequest>
     */
    public static function apply(Builder $query, string $search): Builder
    {
        $matches = DB::table('order_contacts')->select('order_id');

        foreach (array_filter(explode(' ', trim($search))) as $word) {
            $like = '%'.$word.'%';
            $matches->where(static fn (QueryBuilder $contact): QueryBuilder => $contact->whereLike('first_name', $like)->orWhereLike('last_name', $like));
        }

        $query->getQuery()->whereIn('returns.order_id', $matches);

        return $query;
    }
}
