<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Services\Localization\TurkishText;
use App\Services\Regions\ProvinceNeighbours;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Turkish provinces (plate code) and districts from database/seeders/data/tr_provinces_districts.json.
 * Source: ubeydeozdmr/turkiye-api, datasets/2025 (MIT licence, Copyright (c) 2022-2026 Ubeyde Emir Özdemir): 81 provinces, 973 districts.
 * Idempotent: existing rows keep their id and active flag; only names are refreshed. Which provinces border each other comes from
 * tr_province_neighbours.json and is written once; afterwards it belongs to the service region screen (spec 111).
 */
final class GeographySeeder extends Seeder
{
    private const int CHUNK_SIZE = 500;

    public function run(TurkishText $text, ProvinceNeighbours $neighbours): void
    {
        $provinces = $this->provinces(database_path('seeders/data/tr_provinces_districts.json'));

        if (! DB::table('countries')->where('code', 'TR')->exists()) {
            $this->call(ZoneSeeder::class);
        }

        DB::transaction(function () use ($provinces, $text): void {
            $now = now();
            $provinceRows = [];

            foreach ($provinces as $order => $province) {
                $provinceRows[] = ['country_code' => 'TR', 'official_code' => $province['code'], 'name' => $province['name'], 'name_folded' => $text->fold($province['name']), 'sort_order' => $order + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }

            foreach (array_chunk($provinceRows, self::CHUNK_SIZE) as $chunk) {
                DB::table('provinces')->upsert($chunk, ['country_code', 'official_code'], ['name', 'name_folded', 'sort_order', 'updated_at']);
            }

            $provinceIds = DB::table('provinces')->where('country_code', 'TR')->pluck('id', 'official_code');
            $districtRows = [];

            foreach ($provinces as $province) {
                foreach ($province['districts'] as $district) {
                    $districtRows[] = ['province_id' => (int) $provinceIds[$province['code']], 'official_code' => $district['code'], 'name' => $district['name'], 'name_folded' => $text->fold($district['name']), 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
                }
            }

            foreach (array_chunk($districtRows, self::CHUNK_SIZE) as $chunk) {
                DB::table('districts')->upsert($chunk, ['province_id', 'official_code'], ['name', 'name_folded', 'updated_at']);
            }

            $this->deactivateRemoved($provinces, $provinceIds->all(), $now);
        });

        /** @var array{pairs: list<array{0: string, 1: string}>} $borders */
        $borders = json_decode((string) file_get_contents(database_path('seeders/data/tr_province_neighbours.json')), true, 512, JSON_THROW_ON_ERROR);
        $neighbours->seed($borders['pairs']);
    }

    /**
     * The data set with its header (source, licence, retrieval date, SHA-256 of the province list, SED-06); a list that does
     * not match its digest is refused.
     *
     * @return array<int, array{code: string, name: string, districts: list<array{code: string, name: string}>}>
     */
    private function provinces(string $file): array
    {
        $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

        if (! is_array($data) || ! is_array($data['provinces'] ?? null) || hash('sha256', json_encode($data['provinces'], $flags)) !== ($data['sha256'] ?? null)) {
            throw new RuntimeException('The province data file is not readable or differs from its recorded digest.');
        }

        /** @var array<int, array{code: string, name: string, districts: list<array{code: string, name: string}>}> $provinces */
        $provinces = $data['provinces'];

        return $provinces;
    }

    /**
     * A province or district that left the data set is switched off, never deleted, so old addresses keep their row (SED-04).
     *
     * @param  array<int, array{code: string, districts: list<array{code: string}>}>  $provinces
     * @param  array<array-key, mixed>  $provinceIds  official code => id
     */
    private function deactivateRemoved(array $provinces, array $provinceIds, \DateTimeInterface $now): void
    {
        DB::table('provinces')->where('country_code', 'TR')->whereNotIn('official_code', array_column($provinces, 'code'))->where('is_active', true)
            ->update(['is_active' => false, 'updated_at' => $now]);

        foreach ($provinces as $province) {
            DB::table('districts')->where('province_id', (int) $provinceIds[$province['code']])->whereNotIn('official_code', array_column($province['districts'], 'code'))
                ->where('is_active', true)->update(['is_active' => false, 'updated_at' => $now]);
        }

        DB::table('districts')->whereIn('province_id', DB::table('provinces')->where('country_code', 'TR')->where('is_active', false)->select('id'))
            ->where('is_active', true)->update(['is_active' => false, 'updated_at' => $now]);
    }
}
