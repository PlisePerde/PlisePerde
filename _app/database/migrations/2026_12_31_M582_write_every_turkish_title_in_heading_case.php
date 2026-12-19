<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Localization\TurkishText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every Turkish title starts each word with a capital (TRK-07, user decision 18.12.2026, ADR-0849): "Karabük plise perde: ölçü rehberi
 * ve kargo" becomes "Karabük Plise Perde: Ölçü Rehberi ve Kargo". Only the first letters change (TurkishText::heading): the
 * conjunctions, "vs", units, abbreviations and live tokens keep their case, and the wording stays as the editor wrote it.
 */
return new class extends Migration
{
    /** @var list<array{0: string, 1: string}> */
    private const array COLUMNS = [
        ['seo_metadata', 'meta_title'],
        ['page_translations', 'title'],
        ['post_translations', 'title'],
        ['category_translations', 'name'],
        ['product_translations', 'name'],
        ['product_translations', 'short_name'],
        ['store_page_texts', 'title'],
        ['gallery_group_translations', 'name'],
    ];

    public function up(): void
    {
        $text = app(TurkishText::class);
        $stamped = static fn (string $table): bool => Schema::hasColumn($table, 'updated_at');

        foreach (self::COLUMNS as [$table, $column]) {
            DB::table($table)->where('locale', 'tr')->whereNotNull($column)->orderBy('id')->select(['id', $column])->each(static function (object $row) use ($table, $column, $text, $stamped): void {
                $heading = $text->heading((string) $row->{$column});

                if ($heading !== $row->{$column}) {
                    DB::table($table)->where('id', $row->id)->update([$column => $heading] + ($stamped($table) ? ['updated_at' => now()] : []));
                }
            });
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a title is not set back to lower case. */
    public function down(): void {}
};
