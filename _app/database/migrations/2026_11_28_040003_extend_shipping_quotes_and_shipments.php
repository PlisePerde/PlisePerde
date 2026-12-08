<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A quote remembers the packages and the discount basis it was priced with (KRG-17, KRG-10); a shipment remembers that its
 * unresolved tracking was reported to staff (shipping.md edge cases). docs/04-database/schema/shipping.md.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** The package list of one quote (DBC-38 snapshot limit). */
    private const string PARCELS_CHECK = 'ck_shipping_quotes_parcels_snapshot_json';

    public function up(): void
    {
        Schema::table('shipping_quotes', function (Blueprint $table): void {
            $table->json('parcels_snapshot')->nullable();
            $table->char('promotion_key', 64)->nullable();
        });

        Schema::table('shipments', function (Blueprint $table): void {
            $table->dateTime('stale_alerted_at')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('shipping_quotes', [self::PARCELS_CHECK => 'parcels_snapshot IS NULL OR (json_valid(parcels_snapshot) AND length(CAST(parcels_snapshot AS BLOB)) <= 65536)']);

            return;
        }

        DB::statement('ALTER TABLE shipping_quotes ADD CONSTRAINT '.self::PARCELS_CHECK.' CHECK (parcels_snapshot IS NULL OR JSON_STORAGE_SIZE(parcels_snapshot) <= 65536)');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('shipping_quotes', [self::PARCELS_CHECK]);
        } else {
            DB::statement('ALTER TABLE shipping_quotes DROP CHECK '.self::PARCELS_CHECK);
        }

        Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn('stale_alerted_at'));
        Schema::table('shipping_quotes', fn (Blueprint $table) => $table->dropColumn(['parcels_snapshot', 'promotion_key']));
    }
};
