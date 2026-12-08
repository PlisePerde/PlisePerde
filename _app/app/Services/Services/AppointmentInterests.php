<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\PublicationStatus;
use Illuminate\Support\Facades\DB;

/**
 * What a visitor may say they are interested in on the free survey and showroom forms (HZM-27, HZM-34): the shop's published
 * main categories, so the list follows the catalogue without a setting of its own.
 */
final readonly class AppointmentInterests
{
    /**
     * @return array<int, string> category id => name in the language
     */
    public function options(string $locale): array
    {
        return DB::table('categories as c')->join('category_translations as t', static fn ($join) => $join->on('t.category_id', '=', 'c.id')->where('t.locale', $locale))
            ->where('c.status', PublicationStatus::Published->value)->whereNull('c.parent_id')->orderBy('c.sort_order')->orderBy('c.id')
            ->get(['c.id', 't.name'])->mapWithKeys(static fn (object $row): array => [(int) $row->id => (string) $row->name])->all();
    }

    /**
     * Keeps only the ids of published categories; null when nothing is left.
     *
     * @param  list<int>  $ids
     * @return list<int>|null
     */
    public function known(array $ids): ?array
    {
        if ($ids === []) {
            return null;
        }

        $found = DB::table('categories')->whereIn('id', $ids)->where('status', PublicationStatus::Published->value)->orderBy('id')->pluck('id')->map(intval(...))->all();

        return $found === [] ? null : array_values($found);
    }

    /**
     * The chosen names, for the staff screens.
     *
     * @param  list<int>|null  $ids
     * @return list<string>
     */
    public function names(?array $ids, string $locale): array
    {
        return array_values(array_intersect_key($this->options($locale), array_flip($ids ?? [])));
    }
}
