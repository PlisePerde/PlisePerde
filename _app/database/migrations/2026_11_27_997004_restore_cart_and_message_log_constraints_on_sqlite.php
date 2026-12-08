<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Older SQLite databases were built while 140001, 490001 and 520001 still differed from what they are now, and a foreign key added to
 * an existing SQLite table drops its CHECKs. Fresh databases hold all of this already, so every step skips what is there:
 * - `carts` gets its owner / status / version CHECKs and the one-cart-per-quote unique index;
 * - `message_logs` gets its purpose / status CHECKs.
 * Rows are kept; a row that already breaks a rule stops the migration before anything changes. SQLite only, MySQL always had them.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const array CART_CHECKS = [
        'ck_carts_owner' => 'user_id IS NOT NULL OR guest_token_hash IS NOT NULL',
        'ck_carts_status' => "status IN ('active', 'checking_out', 'converted', 'merged', 'expired')",
        'ck_carts_version' => 'version >= 1',
    ];

    private const array MESSAGE_LOG_CHECKS = [
        'ck_message_logs_purpose' => "purpose in ('transactional', 'commercial')",
        'ck_message_logs_status' => "status in ('queued', 'sent', 'delivered', 'failed', 'bounced', 'opened', 'clicked')",
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        SqliteCheckRebuilder::add('carts', self::CART_CHECKS);
        SqliteCheckRebuilder::add('message_logs', self::MESSAGE_LOG_CHECKS);

        // `carts.quote_id` is gone after the quote module removal (ADR-0713); an index on the missing name would become a constant on SQLite.
        if (Schema::hasColumn('carts', 'quote_id') && ! Schema::hasIndex('carts', 'uq_carts_quote')) {
            Schema::table('carts', fn (Blueprint $table) => $table->unique('quote_id', 'uq_carts_quote'));
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        SqliteCheckRebuilder::drop('carts', array_keys(self::CART_CHECKS));
        SqliteCheckRebuilder::drop('message_logs', array_keys(self::MESSAGE_LOG_CHECKS));
    }
};
