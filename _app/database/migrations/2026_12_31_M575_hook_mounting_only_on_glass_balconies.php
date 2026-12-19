<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hook mounting belongs to glass balcony panels only (user rule 16.12.2026, confirmed 18.12.2026; ADR-0844): windows take the screwed,
 * adhesive, bracket or portray types. The comparison pages, the mounting pages, two guides and a spare-part text still offered the hook
 * for opening windows or as the tenant's no-drill choice; those sentences now name the glass balcony sash or the adhesive type, in every
 * language. Each sentence is replaced only while it still reads as seeded, so a text the editor rewrote in the panel is left alone.
 * Lists that name every mounting type stay. The sentences live in `database/seeders/data/hook-only-glass-balcony.json`; the seed files
 * carry the new wording.
 */
return new class extends Migration
{
    /** @var list<array{string, list<string>, list<string>, bool}> table, plain text columns, JSON columns, whether it keeps `updated_at` */
    private const array COLUMNS = [
        ['page_translations', ['summary'], ['content_blocks'], true],
        ['seo_metadata', ['meta_title', 'meta_description'], ['faq'], true],
        ['post_translations', [], ['content_blocks'], true],
        ['product_translations', ['description'], ['content_blocks'], false],
        ['product_questions', ['answer'], [], true],
    ];

    public function up(): void
    {
        /** @var array<string, list<array{string, string}>> $sentences */
        $sentences = json_decode((string) file_get_contents(database_path('seeders/data/hook-only-glass-balcony.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($sentences): void {
            foreach ($sentences as $locale => $pairs) {
                $search = array_column($pairs, 0);
                $replace = array_column($pairs, 1);

                foreach (self::COLUMNS as [$table, $plain, $json, $stamped]) {
                    $this->rewrite($table, $plain, $json, $stamped, $locale, $search, $replace);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  list<string>  $plain
     * @param  list<string>  $json
     * @param  list<string>  $search
     * @param  list<string>  $replace
     */
    private function rewrite(string $table, array $plain, array $json, bool $stamped, string $locale, array $search, array $replace): void
    {
        foreach (DB::table($table)->where('locale', $locale)->get(['id', ...$plain, ...$json]) as $row) {
            $changes = [];

            foreach ($plain as $column) {
                $text = $row->{$column};

                if (is_string($text) && ($new = str_replace($search, $replace, $text)) !== $text) {
                    $changes[$column] = $new;
                }
            }

            foreach ($json as $column) {
                $decoded = is_string($row->{$column}) ? json_decode($row->{$column}, true) : null;

                if (is_array($decoded) && ($new = $this->walk($decoded, $search, $replace)) !== $decoded) {
                    $changes[$column] = json_encode($new, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
                }
            }

            if ($changes !== []) {
                DB::table($table)->where('id', $row->id)->update($stamped ? $changes + ['updated_at' => now()] : $changes);
            }
        }
    }

    /**
     * @param  array<mixed>  $value
     * @param  list<string>  $search
     * @param  list<string>  $replace
     * @return array<mixed>
     */
    private function walk(array $value, array $search, array $replace): array
    {
        foreach ($value as $key => $item) {
            $value[$key] = match (true) {
                is_string($item) => str_replace($search, $replace, $item),
                is_array($item) => $this->walk($item, $search, $replace),
                default => $item,
            };
        }

        return $value;
    }

    /** Forward only: the editor may change any sentence in the panel. */
    public function down(): void {}
};
