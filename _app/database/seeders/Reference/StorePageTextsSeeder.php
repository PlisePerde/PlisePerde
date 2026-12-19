<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\StorePageText;
use App\Services\Content\RichText;
use App\Services\Content\StorePageTexts;
use App\Services\Localization\Locales;
use Illuminate\Database\Seeder;

/**
 * Seeds the guides below the tool of the favourites and the comparison page (spec 101, ADR-0838) from
 * `database/seeders/data/store-page-texts.php`, in every active language. A language that already has a row is left alone, so an
 * editor's text is never overwritten.
 */
final class StorePageTextsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array<string, array<string, array{title: string, body: string}>> $texts */
        $texts = require database_path('seeders/data/store-page-texts.php');
        $active = app(Locales::class)->codes();

        foreach (array_intersect_key($texts, array_flip(StorePageTexts::PAGES)) as $page => $locales) {
            foreach (array_intersect_key($locales, array_flip($active)) as $locale => $text) {
                StorePageText::query()->firstOrCreate(['page_key' => $page, 'locale' => $locale], ['title' => $text['title'], 'body' => RichText::store($text['body'])]);
            }
        }
    }
}
