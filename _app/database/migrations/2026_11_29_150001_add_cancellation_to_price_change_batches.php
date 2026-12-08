<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A scheduled price change can be cancelled with a reason before it runs (AE-03). Additive: the status list gains `cancelled`.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string STATUS_CHECK = 'ck_price_change_batches_status';

    private const string FOREIGN_KEY = 'fk_price_change_batches_cancelled_by';

    public function up(): void
    {
        Schema::table('price_change_batches', static function (Blueprint $table): void {
            $table->string('cancel_reason', 500)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->unsignedBigInteger('cancelled_by_user_id')->nullable();
        });

        $this->statuses("status IN ('scheduled','applied','reverted','failed','cancelled')");

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('price_change_batches', 'cancelled_by_user_id', 'users', 'id', 'set null');

            return;
        }

        Schema::table('price_change_batches', static fn (Blueprint $table) => $table->foreign('cancelled_by_user_id', self::FOREIGN_KEY)->references('id')->on('users')->nullOnDelete());
    }

    public function down(): void
    {
        // The older status list has no word for a cancelled change, so rolling back stops while such a row exists.
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('price_change_batches', 'cancelled_by_user_id', 'users');
        } else {
            Schema::table('price_change_batches', static fn (Blueprint $table) => $table->dropForeign(self::FOREIGN_KEY));
        }

        $this->statuses("status IN ('scheduled','applied','reverted','failed')");
        Schema::table('price_change_batches', static fn (Blueprint $table) => $table->dropColumn(['cancel_reason', 'cancelled_at', 'cancelled_by_user_id']));
    }

    private function statuses(string $rule): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('price_change_batches', [self::STATUS_CHECK]);
            SqliteCheckRebuilder::add('price_change_batches', [self::STATUS_CHECK => $rule]);

            return;
        }

        DB::statement('ALTER TABLE price_change_batches DROP CHECK '.self::STATUS_CHECK);
        DB::statement('ALTER TABLE price_change_batches ADD CONSTRAINT '.self::STATUS_CHECK." CHECK ({$rule})");
    }
};
