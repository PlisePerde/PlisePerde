<?php

declare(strict_types=1);

namespace App\Services\Database;

use App\Models\SeoMetadata;
use App\Services\Seo\SeoMetadataStore;
use Illuminate\Support\Facades\DB;

/**
 * Registers the social pictures already chosen in the SEO panel in `media_usages` (DBC-31): new saves register them themselves.
 * Running it again changes nothing.
 */
final class SocialPictureUsageBackfill
{
    private const int CHUNK = 500;

    public static function run(): void
    {
        DB::table('seo_metadata')->whereNotNull('og_media_id')->orderBy('id')->chunkById(self::CHUNK, static function ($rows): void {
            foreach ($rows as $row) {
                DB::table('media_usages')->insertOrIgnore(['media_id' => $row->og_media_id, 'usable_type' => (new SeoMetadata)->getMorphClass(), 'usable_id' => $row->id, 'field' => SeoMetadataStore::MEDIA_FIELD, 'created_at' => now()]);
            }
        });
    }
}
