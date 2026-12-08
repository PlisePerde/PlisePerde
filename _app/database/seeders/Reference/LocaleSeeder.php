<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

use App\Models\Locale;
use Illuminate\Database\Seeder;

/**
 * Reference rows for the five launch languages (AGENTS.md rule 5). Safe to run repeatedly:
 * existing rows keep their active flag and order, so a later admin change is never overwritten.
 */
final class LocaleSeeder extends Seeder
{
    /**
     * @var list<array{code: string, language_tag: string, name: string}>
     */
    private const array LOCALES = [
        ['code' => 'tr', 'language_tag' => 'tr-TR', 'name' => 'Türkçe'],
        ['code' => 'en', 'language_tag' => 'en-US', 'name' => 'English'],
        ['code' => 'de', 'language_tag' => 'de-DE', 'name' => 'Deutsch'],
        ['code' => 'fr', 'language_tag' => 'fr-FR', 'name' => 'Français'],
        ['code' => 'nl', 'language_tag' => 'nl-NL', 'name' => 'Nederlands'],
    ];

    public function run(): void
    {
        foreach (self::LOCALES as $index => $locale) {
            Locale::query()->firstOrCreate(['code' => $locale['code']], [
                'language_tag' => $locale['language_tag'],
                'name' => $locale['name'],
                'is_default' => $index === 0,
                'default_key' => $index === 0 ? 'default' : null,
                'is_active' => true,
                'sort_order' => $index + 1,
            ]);
        }
    }
}
