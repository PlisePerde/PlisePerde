<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * docs/04-database/schema/customers.md §2: a review may be a rating alone (YRM-08), hiding keeps its reason (YRM-20), a store
 * review keeps its rejection reason (YRM-16) and a rejected question can be marked as holding personal data (YRM-41).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::relaxColumns('reviews', ['body']);
        } else {
            Schema::table('reviews', fn (Blueprint $table) => $table->text('body')->nullable()->change());
        }

        Schema::table('reviews', function (Blueprint $table): void {
            $table->string('hide_reason', 500)->nullable();
        });

        Schema::table('store_reviews', function (Blueprint $table): void {
            $table->string('reject_reason', 32)->nullable();
            $table->string('hide_reason', 500)->nullable();
        });

        Schema::table('product_questions', function (Blueprint $table): void {
            $table->string('reject_reason', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('product_questions', fn (Blueprint $table) => $table->dropColumn('reject_reason'));
        Schema::table('store_reviews', fn (Blueprint $table) => $table->dropColumn(['reject_reason', 'hide_reason']));
        Schema::table('reviews', fn (Blueprint $table) => $table->dropColumn('hide_reason'));

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::requireColumns('reviews', ['body']);
        } else {
            Schema::table('reviews', fn (Blueprint $table) => $table->text('body')->nullable(false)->change());
        }
    }
};
