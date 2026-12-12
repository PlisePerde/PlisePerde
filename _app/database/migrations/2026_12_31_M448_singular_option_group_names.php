<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A cart line reads "Montaj Tipi: Kancalı" and "Profil Rengi: Gri": the chosen value follows a singular name, so the two Turkish group names
 * lose their plural. Only rows still holding the plural change, so a name an editor chose is kept.
 */
return new class extends Migration
{
    /** @var list<array{string, string, string}> group code, plural name, singular name */
    private const array RENAMES = [
        ['mounting', 'Montaj Tipleri', 'Montaj Tipi'],
        ['profile_colour', 'Profil Renkleri', 'Profil Rengi'],
    ];

    public function up(): void
    {
        $this->rename(1, 2);
    }

    public function down(): void
    {
        $this->rename(2, 1);
    }

    private function rename(int $from, int $to): void
    {
        foreach (self::RENAMES as $row) {
            DB::table('option_group_translations')
                ->whereIn('option_group_id', DB::table('option_groups')->select('id')->where('code_key', $row[0]))
                ->where('locale', 'tr')->where('name', $row[$from])
                ->update(['name' => $row[$to]]);
        }
    }
};
