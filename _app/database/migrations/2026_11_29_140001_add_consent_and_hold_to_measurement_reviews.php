<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How and when the customer agreed to a price rise from an on-site measurement (L-02), and whether staff held the line's
 * production until that difference is paid (L-04). Additive; earlier decisions keep empty values and hold nothing.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /** @var array<string, string> */
    private const array CHECKS = [
        'ck_measurement_reviews_consent_channel' => "customer_consent_channel IS NULL OR customer_consent_channel IN ('phone', 'whatsapp', 'email', 'in_person', 'written')",
        'ck_measurement_reviews_holds_production_bool' => 'holds_production IN (0, 1)',
    ];

    public function up(): void
    {
        Schema::table('measurement_reviews', static function (Blueprint $table): void {
            $channel = $table->string('customer_consent_channel', 16)->nullable();

            if (DB::getDriverName() !== 'sqlite') {
                $channel->collation('utf8mb4_0900_bin');
            }

            $table->dateTime('customer_consented_at')->nullable();
            $table->string('customer_consent_note', 500)->nullable();
            $table->boolean('holds_production')->default(false);
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('measurement_reviews', self::CHECKS);

            return;
        }

        foreach (self::CHECKS as $name => $rule) {
            DB::statement("ALTER TABLE measurement_reviews ADD CONSTRAINT {$name} CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('measurement_reviews', array_keys(self::CHECKS));
        } else {
            foreach (array_keys(self::CHECKS) as $name) {
                DB::statement("ALTER TABLE measurement_reviews DROP CHECK {$name}");
            }
        }

        Schema::table('measurement_reviews', static fn (Blueprint $table) => $table->dropColumn(['customer_consent_channel', 'customer_consented_at', 'customer_consent_note', 'holds_production']));
    }
};
