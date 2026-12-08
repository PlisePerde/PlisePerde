<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * TD-248: a Dutch mounting option read "In de neus" (in the nose) for what the Turkish side calls "Cam İçi (Nişe)", the recess of the
 * window. Only that exact wrong text is replaced; a shop that wrote its own words keeps them.
 */
return new class extends Migration
{
    private const string WRONG = 'In de neus';

    private const string RIGHT = 'In de vensternis';

    public function up(): void
    {
        DB::table('option_translations')->where('locale', 'nl')->where('name', self::WRONG)->update(['name' => self::RIGHT]);
    }

    public function down(): void
    {
        DB::table('option_translations')->where('locale', 'nl')->where('name', self::RIGHT)->update(['name' => self::WRONG]);
    }
};
