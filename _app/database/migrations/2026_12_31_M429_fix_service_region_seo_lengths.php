<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings the search titles and descriptions of the service region pages to the house rules: a title of 30 to 55 characters and a
 * description of 140 to 155, both opening with the page name. The new texts live in the seeder data file; a row is rewritten only
 * while its text breaks a rule, so a text an editor has already corrected in the panel is never overwritten.
 */
return new class extends Migration
{
    private const int TITLE_MIN = 30;

    private const int TITLE_MAX = 55;

    private const int DESCRIPTION_MIN = 140;

    private const int DESCRIPTION_MAX = 155;

    public function up(): void
    {
        /** @var array{hub: array<string, mixed>, regions: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/service-regions.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ([$data['hub'], ...$data['regions']] as $row) {
            $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $row['slug'])->value('page_id');

            if ($pageId === null) {
                continue;
            }

            $name = (string) (DB::table('service_regions')->where('page_id', $pageId)->value('place_name') ?? $row['title']);
            $current = DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->first(['meta_title', 'meta_description']);

            if ($current === null) {
                continue;
            }

            $changes = [];

            if (! $this->fits((string) $current->meta_title, $name, self::TITLE_MIN, self::TITLE_MAX)) {
                $changes['meta_title'] = $row['meta_title'];
            }

            if (! $this->fits((string) $current->meta_description, $name, self::DESCRIPTION_MIN, self::DESCRIPTION_MAX)) {
                $changes['meta_description'] = $row['meta_description'];
            }

            if ($changes !== []) {
                DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->update($changes + ['updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // The previous texts broke the rules; nothing is restored.
    }

    private function fits(string $text, string $name, int $min, int $max): bool
    {
        $length = mb_strlen($text);
        $next = mb_substr($text, mb_strlen($name), 1);

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && in_array($next, [' ', ',', ':'], true);
    }
};
