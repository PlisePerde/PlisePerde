<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Paid work outside the warranty is offered with its price and done only after the customer's recorded yes (IAD-74).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array CHECKS = [
        'ck_service_requests_paid' => '(paid_work_amount_minor IS NULL) = (paid_work_offered_at IS NULL)',
        'ck_service_requests_amount' => 'paid_work_amount_minor IS NULL OR paid_work_amount_minor > 0',
        'ck_service_requests_decision' => "paid_work_decision IS NULL OR (paid_work_decision IN ('approved','declined') AND paid_work_decided_at IS NOT NULL AND paid_work_decided_by IN ('customer','staff'))",
    ];

    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table): void {
            $table->bigInteger('paid_work_amount_minor')->nullable();
            $table->char('paid_work_currency', 3)->nullable();
            $table->string('paid_work_description', 1000)->nullable();
            $table->dateTime('paid_work_offered_at')->nullable();
            $table->string('paid_work_decision', 16)->nullable();
            $table->dateTime('paid_work_decided_at')->nullable();
            $table->string('paid_work_decided_by', 16)->nullable();
            $table->string('paid_work_decision_note', 500)->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('service_requests', self::CHECKS);

            return;
        }

        foreach (self::CHECKS as $name => $expression) {
            DB::statement("ALTER TABLE service_requests ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('service_requests', array_keys(self::CHECKS));
        } else {
            foreach (array_keys(self::CHECKS) as $name) {
                DB::statement("ALTER TABLE service_requests DROP CHECK {$name}");
            }
        }

        Schema::table('service_requests', function (Blueprint $table): void {
            $table->dropColumn(['paid_work_amount_minor', 'paid_work_currency', 'paid_work_description', 'paid_work_offered_at', 'paid_work_decision', 'paid_work_decided_at', 'paid_work_decided_by', 'paid_work_decision_note']);
        });
    }
};
