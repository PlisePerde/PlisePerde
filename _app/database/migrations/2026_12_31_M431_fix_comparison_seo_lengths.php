<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings the search titles and descriptions of the comparison pages (hub and twelve comparisons, every language) to the house rules: a title
 * of 30 to 55 characters and a description of 140 to 155, both opening with the page name. The new texts live in the seeder data
 * files; a row is rewritten only while its text breaks a rule, so a text an editor has already corrected is never overwritten.
 */
return new class extends Migration
{
    private const array SEPARATORS = [' ', ',', ':', "\u{202F}", "\u{00A0}"];

    public function up(): void
    {
        foreach (glob(database_path('seeders/data/comparison-pages/*.json')) ?: [] as $file) {
            /** @var array{locales: array<string, array{title: string, slug: string, meta_title: string|null, meta_description: string|null}>} $definition */
            $definition = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

            foreach ($definition['locales'] as $locale => $row) {
                $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');
                $current = $pageId === null ? null : DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->first(['meta_title', 'meta_description']);

                if ($current === null) {
                    continue;
                }

                $changes = [];

                if ($row['meta_title'] !== null && ! $this->fits((string) $current->meta_title, $row['title'], 30, 55)) {
                    $changes['meta_title'] = $row['meta_title'];
                }

                if ($row['meta_description'] !== null && ! $this->fits((string) $current->meta_description, $row['title'], 140, 155)) {
                    $changes['meta_description'] = $row['meta_description'];
                }

                if ($changes !== []) {
                    DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update($changes + ['updated_at' => now()]);
                }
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

        return $length >= $min && $length <= $max && str_starts_with($text, $name) && ($text === $name || in_array(mb_substr($text, mb_strlen($name), 1), self::SEPARATORS, true));
    }
};
