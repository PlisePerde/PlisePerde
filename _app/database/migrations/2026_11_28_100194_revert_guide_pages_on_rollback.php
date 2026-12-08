<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rollback data step of the guide page kind (MIG-03): guide pages become standard pages before the CHECK is narrowed.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nothing to do: this step only undoes data on rollback.
    }

    public function down(): void
    {
        DB::table('pages')->where('kind', 'guide')->update(['kind' => 'standard']);
    }
};
