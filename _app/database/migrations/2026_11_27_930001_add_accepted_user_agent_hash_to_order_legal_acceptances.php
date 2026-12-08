<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Proof of acceptance names the device as well as the address (YSL-16): the user agent is kept as a keyed hash, like the
 * IP address, so the raw browser string is never stored (KVKK data minimisation). Rows from before this change stay NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_legal_acceptances', function (Blueprint $table): void {
            $table->char('accepted_user_agent_hash', 64)->nullable()->after('accepted_ip_hash');
        });
    }

    public function down(): void
    {
        Schema::table('order_legal_acceptances', function (Blueprint $table): void {
            $table->dropColumn('accepted_user_agent_hash');
        });
    }
};
