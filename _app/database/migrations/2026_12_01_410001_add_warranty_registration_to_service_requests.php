<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The warranty registration a service request was judged against (PNL-04-0625). The replacement order is the existing
 * part_order_id column (ADR 0134), so only this link is new.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->keepingChecks('service_requests', static function (): void {
            Schema::table('service_requests', function (Blueprint $table): void {
                $table->unsignedBigInteger('warranty_registration_id')->nullable()->after('part_order_id');
                $table->foreign('warranty_registration_id', 'fk_service_requests_warranty')->references('id')->on('warranty_registrations')->nullOnDelete();
            });
        });
    }

    public function down(): void
    {
        $this->keepingChecks('service_requests', static function (): void {
            Schema::table('service_requests', function (Blueprint $table): void {
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['warranty_registration_id'] : 'fk_service_requests_warranty');
                $table->dropColumn('warranty_registration_id');
            });
        });
    }

    /**
     * Adding a foreign key rebuilds a SQLite table without its CHECKs, so they are read first and put back (MIG-21).
     */
    private function keepingChecks(string $table, Closure $change): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $change();

            return;
        }

        $checks = SqliteCheckRebuilder::checks($table);
        $change();
        SqliteCheckRebuilder::add($table, $checks);
    }
};
