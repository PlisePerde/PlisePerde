<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cookie consent evidence (KVG-13): an append-only log of the visitor's choices. No IP address is stored; the anonymous
 * consent id ties a visitor's records together without identifying a person.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('cookie_consents', function (Blueprint $table): void {
            $table->id();
            $table->char('consent_id', 26)->collation('utf8mb4_0900_bin');
            $table->boolean('analytics');
            $table->boolean('marketing');
            $table->unsignedInteger('policy_version');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('action', 32);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('created_at');

            $table->index(['consent_id', 'id'], 'ix_cookie_consents_consent');
            $table->foreign('user_id', 'fk_cookie_consents_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_cookie_consents_action' => "action IN ('accept_all','reject_all','custom','withdraw')",
            'ck_cookie_consents_flags' => 'analytics IN (0, 1) AND marketing IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cookie_consents');
    }
};
