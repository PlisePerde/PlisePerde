<?php

declare(strict_types=1);

namespace App\Services\Regions;

use Illuminate\Support\Facades\DB;

/**
 * Which provinces share a land border (spec 111, ADR-0855). A pair is one row, the smaller id first (`ck_province_neighbours_order`),
 * so a change made on one province's screen holds for the other one too.
 */
final readonly class ProvinceNeighbours
{
    private const string TABLE = 'province_neighbours';

    /**
     * @return list<int> the ids of the provinces that border this one
     */
    public function of(int $provinceId): array
    {
        $after = DB::table(self::TABLE)->where('province_id', $provinceId)->pluck('neighbour_province_id');
        $before = DB::table(self::TABLE)->where('neighbour_province_id', $provinceId)->pluck('province_id');

        return array_values($after->merge($before)->map(intval(...))->sort()->all());
    }

    /**
     * Makes these the neighbours of the province; pairs that stay keep their row.
     *
     * @param  list<int>  $neighbourIds
     */
    public function sync(int $provinceId, array $neighbourIds): void
    {
        $wanted = array_values(array_unique(array_filter($neighbourIds, static fn (int $id): bool => $id > 0 && $id !== $provinceId)));
        $current = $this->of($provinceId);

        DB::transaction(function () use ($provinceId, $wanted, $current): void {
            foreach (array_diff($current, $wanted) as $id) {
                DB::table(self::TABLE)->where('province_id', min($provinceId, $id))->where('neighbour_province_id', max($provinceId, $id))->delete();
            }

            $this->add(array_map(static fn (int $id): array => [$provinceId, $id], array_values(array_diff($wanted, $current))));
        });
    }

    /**
     * Fills an empty table with the standard pairs, given as plate codes; a table an editor already works on is left alone.
     *
     * @param  list<array{0: string, 1: string}>  $pairs
     */
    public function seed(array $pairs): void
    {
        if (DB::table(self::TABLE)->exists()) {
            return;
        }

        $ids = DB::table('provinces')->where('country_code', 'TR')->pluck('id', 'official_code');

        $this->add(array_values(array_map(
            static fn (array $pair): array => [(int) $ids[$pair[0]], (int) $ids[$pair[1]]],
            array_filter($pairs, static fn (array $pair): bool => $ids->has($pair[0]) && $ids->has($pair[1])),
        )));
    }

    /**
     * @param  list<array{0: int, 1: int}>  $pairs
     */
    private function add(array $pairs): void
    {
        $now = now();

        if ($pairs !== []) {
            DB::table(self::TABLE)->insert(array_map(static fn (array $pair): array => [
                'province_id' => min($pair), 'neighbour_province_id' => max($pair), 'created_at' => $now, 'updated_at' => $now,
            ], $pairs));
        }
    }
}
