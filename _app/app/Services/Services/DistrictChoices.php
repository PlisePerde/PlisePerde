<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Services\Localization\TurkishText;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Districts as staff pick them for the service area: "province – district", keyed by the official code the setting stores.
 */
final class DistrictChoices
{
    private const int LIMIT = 50;

    /**
     * @return array<string, string>
     */
    public static function search(string $search): array
    {
        $pattern = '%'.addcslashes(app(TurkishText::class)->fold(trim($search)), '%_\\').'%';

        return self::map(self::query()->where(static fn (Builder $match): Builder => $match->whereLike('d.name_folded', $pattern)->orWhereLike('p.name_folded', $pattern))->limit(self::LIMIT));
    }

    /**
     * @param  list<string>  $codes
     * @return array<string, string> only the codes that belong to a district
     */
    public static function labels(array $codes): array
    {
        return self::map(self::query()->whereIn('d.official_code', $codes));
    }

    private static function query(): Builder
    {
        return DB::table('districts as d')->join('provinces as p', 'p.id', '=', 'd.province_id')->orderBy('p.name_folded')->orderBy('d.name_folded');
    }

    /**
     * @return array<string, string>
     */
    private static function map(Builder $query): array
    {
        return $query->get(['d.official_code', 'd.name', 'p.name as province'])
            ->mapWithKeys(static fn (object $row): array => [(string) $row->official_code => $row->province.' – '.$row->name])->all();
    }
}
