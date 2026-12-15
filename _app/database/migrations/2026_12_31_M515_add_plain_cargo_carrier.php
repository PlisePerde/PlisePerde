<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A sixth carrier, a plain "Kargo" without an API whose delivery an operator confirms by hand (SKR-01, KRG-01). The code check takes
 * `cargo`; the row itself comes from the reference seeder, which runs after the migrations on every install.
 */
return new class extends Migration
{
    private const string CODES = "code_key IN ('aras', 'yurtici', 'mng', 'ups', 'custom', 'cargo')";

    private const string CODES_BEFORE = "code_key IN ('aras', 'yurtici', 'mng', 'ups', 'custom')";

    public function up(): void
    {
        $this->replaceCodes(self::CODES);
    }

    public function down(): void
    {
        DB::table('shipping_carriers')->where('code_key', 'cargo')->delete();
        $this->replaceCodes(self::CODES_BEFORE);
    }

    private function replaceCodes(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('shipping_carriers', ['ck_shipping_carriers_code']);
            SqliteCheckRebuilder::add('shipping_carriers', ['ck_shipping_carriers_code' => $expression]);

            return;
        }

        DB::statement('ALTER TABLE shipping_carriers DROP CHECK ck_shipping_carriers_code');
        DB::statement('ALTER TABLE shipping_carriers ADD CONSTRAINT ck_shipping_carriers_code CHECK ('.$expression.')');
    }
};
