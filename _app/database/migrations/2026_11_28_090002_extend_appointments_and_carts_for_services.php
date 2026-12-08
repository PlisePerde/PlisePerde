<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * docs/04-database/schema: a request keeps the product interests (HZM-27, HZM-34) and may carry a photo (HZM-27), a visit's
 * "order placed" result names the order (HZM-30) and a cart keeps the province and district its services were checked for
 * (HZM-05). Adding a foreign key to a SQLite table rebuilds it without its CHECKs, so they are read first and put back.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string PHASE_CHECK = 'ck_appointment_photos_phase';

    private const string INTERESTS_CHECK = 'ck_appointments_interests_json';

    /** The default size limit of a JSON column (DBC-38). */
    private const int INTERESTS_BYTES = 65536;

    public function up(): void
    {
        $this->keepingChecks('appointments', static function (): void {
            Schema::table('appointments', static function (Blueprint $table): void {
                $table->json('interests')->nullable();
                $table->unsignedBigInteger('outcome_order_id')->nullable();
                $table->foreign('outcome_order_id', 'fk_appointments_outcome_order')->references('id')->on('orders')->nullOnDelete();
            });
        });

        $this->keepingChecks('carts', static function (): void {
            Schema::table('carts', static function (Blueprint $table): void {
                $table->unsignedBigInteger('service_province_id')->nullable();
                $table->unsignedBigInteger('service_district_id')->nullable();
                $table->foreign('service_province_id', 'fk_carts_service_province')->references('id')->on('provinces')->nullOnDelete();
                $table->foreign('service_district_id', 'fk_carts_service_district')->references('id')->on('districts')->nullOnDelete();
            });
        });

        $this->limitInterests();
        $this->replacePhaseCheck("phase IN ('request', 'before', 'after')");
    }

    public function down(): void
    {
        // Request photos are kept: while any exists, the wider list of phases stays.
        if (DB::table('appointment_photos')->where('phase', 'request')->doesntExist()) {
            $this->replacePhaseCheck("phase IN ('before', 'after')");
        }

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('appointments', [self::INTERESTS_CHECK]);
        } else {
            DB::statement('ALTER TABLE appointments DROP CHECK '.self::INTERESTS_CHECK);
        }

        $this->keepingChecks('carts', static function (): void {
            Schema::table('carts', static function (Blueprint $table): void {
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['service_province_id'] : 'fk_carts_service_province');
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['service_district_id'] : 'fk_carts_service_district');
                $table->dropColumn(['service_province_id', 'service_district_id']);
            });
        });

        $this->keepingChecks('appointments', static function (): void {
            Schema::table('appointments', static function (Blueprint $table): void {
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['outcome_order_id'] : 'fk_appointments_outcome_order');
                $table->dropColumn(['interests', 'outcome_order_id']);
            });
        });
    }

    private function limitInterests(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('appointments', [self::INTERESTS_CHECK => 'interests IS NULL OR (json_valid(interests) AND length(CAST(interests AS BLOB)) <= '.self::INTERESTS_BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE appointments ADD CONSTRAINT '.self::INTERESTS_CHECK.' CHECK (interests IS NULL OR JSON_STORAGE_SIZE(interests) <= '.self::INTERESTS_BYTES.')');
    }

    private function replacePhaseCheck(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('appointment_photos', [self::PHASE_CHECK]);
            SqliteCheckRebuilder::add('appointment_photos', [self::PHASE_CHECK => $expression]);

            return;
        }

        DB::statement('ALTER TABLE appointment_photos DROP CHECK '.self::PHASE_CHECK);
        DB::statement('ALTER TABLE appointment_photos ADD CONSTRAINT '.self::PHASE_CHECK." CHECK ({$expression})");
    }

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
