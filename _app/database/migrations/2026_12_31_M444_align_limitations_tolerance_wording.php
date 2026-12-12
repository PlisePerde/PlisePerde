<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The tolerance under the pictures is called "size tolerance" (Ölçü Toleransı); the sentence in the "Good to know" tab said
| "production tolerance". Both now use the same word, in every language.
*/
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> */
    private const WORDING = [
        'tr' => ['Üretim toleransı :tolerance', 'Ölçü toleransı :tolerance'],
        'en' => ['The production tolerance is', 'The size tolerance is'],
        'de' => ['Die Fertigungstoleranz beträgt', 'Die Maßtoleranz beträgt'],
        'fr' => ['La tolérance de fabrication est de', 'La tolérance de dimension est de'],
        'nl' => ['De productietolerantie is', 'De maattolerantie is'],
    ];

    public function up(): void
    {
        foreach (self::WORDING as $locale => [$from, $to]) {
            $this->replace($locale, $from, $to);
        }
    }

    public function down(): void
    {
        foreach (self::WORDING as $locale => [$from, $to]) {
            $this->replace($locale, $to, $from);
        }
    }

    private function replace(string $locale, string $from, string $to): void
    {
        DB::table('product_translations')
            ->where('locale', $locale)
            ->where('limitations', 'like', '%'.$from.'%')
            ->get(['id', 'limitations'])
            ->each(fn (object $row): int => DB::table('product_translations')
                ->where('id', $row->id)
                ->update(['limitations' => str_replace($from, $to, (string) $row->limitations)]));
    }
};
