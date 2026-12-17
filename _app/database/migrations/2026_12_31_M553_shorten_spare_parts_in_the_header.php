<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The spare parts category reads "Yedek Parça" in the desktop header's main menu (user decision 17.12.2026, ADR-0828), in every language.
 * The category is found by its Turkish address; a title an editor has already written is kept, and nothing happens where the category is
 * missing.
 */
return new class extends Migration
{
    private const string CATEGORY_SLUG = 'plise-perde-yedek-parca';

    private const array TITLES = ['tr' => 'Yedek Parça', 'en' => 'Spare Parts', 'de' => 'Ersatzteile', 'fr' => 'Pièces détachées', 'nl' => 'Onderdelen'];

    public function up(): void
    {
        $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::CATEGORY_SLUG)->value('category_id');

        if ($categoryId === null) {
            return;
        }

        foreach (self::TITLES as $locale => $title) {
            DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->whereNull('header_title')->update(['header_title' => $title]);
        }
    }

    public function down(): void
    {
        $categoryId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::CATEGORY_SLUG)->value('category_id');

        foreach (self::TITLES as $locale => $title) {
            DB::table('category_translations')->where('category_id', $categoryId)->where('locale', $locale)->where('header_title', $title)->update(['header_title' => null]);
        }
    }
};
