<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\Zone;
use App\Services\Cache\CacheVersions;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The names of a zone per language: an empty name removes that language's row.
 */
final readonly class ZoneNames
{
    public function __construct(private Locales $locales) {}

    /**
     * @return array<string, array{name: string}> language => name
     */
    public function of(int $zoneId): array
    {
        return DB::table('zone_translations')->where('zone_id', $zoneId)->pluck('name', 'locale')->map(static fn (mixed $name): array => ['name' => (string) $name])->all();
    }

    /**
     * @param  array<array-key, mixed>  $translations  language => ['name' => ...]
     */
    public function sync(Zone $zone, array $translations): void
    {
        DB::transaction(function () use ($zone, $translations): void {
            foreach ($this->locales->codes() as $locale) {
                $name = trim((string) ($translations[$locale]['name'] ?? ''));

                if ($name === '') {
                    DB::table('zone_translations')->where('zone_id', $zone->id)->where('locale', $locale)->delete();

                    continue;
                }

                DB::table('zone_translations')->updateOrInsert(['zone_id' => $zone->id, 'locale' => $locale], ['name' => $name]);
            }

            // Query-builder writes fire no model event; zone names appear on guest pages.
            app(CacheVersions::class)->bumpContentAfterCommit();
        });
    }
}
