<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Some carrier tracking templates were written with `{tracking}`, which the shipment list and the order page never replaced (T6-ADM2-001)
 * and the carrier form refuses to save. They take the one placeholder the system knows, `{tracking_number}`. Rows are only rewritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('shipping_carriers')->where('tracking_url_template', 'like', '%{tracking}%')->orderBy('id')->each(static function (object $carrier): void {
            DB::table('shipping_carriers')->where('id', $carrier->id)->update(['tracking_url_template' => str_replace('{tracking}', '{tracking_number}', (string) $carrier->tracking_url_template)]);
        });
    }

    public function down(): void
    {
        // The earlier spelling was never understood by the system, so there is nothing to restore.
    }
};
