<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The profile colours show six cards in a row in the wizard; every other group keeps the default of three. The panel changes it per group.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('option_groups')->where('code_key', 'profile_colour')->update(['card_columns' => 6]);
    }

    public function down(): void
    {
        DB::table('option_groups')->where('code_key', 'profile_colour')->update(['card_columns' => 3]);
    }
};
