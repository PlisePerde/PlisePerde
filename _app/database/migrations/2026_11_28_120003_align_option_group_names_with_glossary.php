<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SOZ-05: seeded option group names follow the glossary. Only rows still holding the old seeded name change, so a name an
 * editor chose is kept.
 */
return new class extends Migration
{
    /** @var list<array{string, string, string, string}> group code, language, old seeded name, glossary name */
    private const array RENAMES = [
        ['mechanism', 'de', 'Mechanik', 'Bedienung'],
        ['mechanism', 'nl', 'Mechanisme', 'Bediening'],
        ['mounting', 'en', 'Mounting', 'Mounting type'],
        ['profile_colour', 'en', 'Profile colour', 'Profile color'],
        ['profile_colour', 'fr', 'Couleur du profil', 'Couleur du profilé'],
    ];

    public function up(): void
    {
        $this->rename(2, 3);
    }

    public function down(): void
    {
        $this->rename(3, 2);
    }

    private function rename(int $from, int $to): void
    {
        foreach (self::RENAMES as $row) {
            DB::table('option_group_translations')
                ->whereIn('option_group_id', DB::table('option_groups')->select('id')->where('code_key', $row[0]))
                ->where('locale', $row[1])->where('name', $row[$from])
                ->update(['name' => $row[$to]]);
        }
    }
};
