<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CK-028: the on/off switch of an e-mail template and the versions of the text staff add to it, one row per save (the
 * newest row of a template and language is the one in use; a row without a body is a return to the default).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('notification_template_states', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('template_key', 64)->collation('utf8mb4_0900_bin');
            $table->boolean('is_enabled')->default(true);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_notification_template_states_public');
            $table->unique('template_key', 'uq_notification_template_states_key');
        }, [
            'ck_notification_template_states_is_enabled_bool' => 'is_enabled IN (0, 1)',
        ]);

        CheckedTable::create('notification_template_versions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('template_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('version_no');
            $table->text('body_html')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_notification_template_versions_public');
            $table->unique(['template_key', 'locale', 'version_no'], 'uq_notification_template_versions_no');
            $table->foreign('locale', 'fk_notification_template_versions_locale')->references('code')->on('locales')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('changed_by', 'fk_notification_template_versions_user')->references('id')->on('users')->nullOnDelete();
        }, []);
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_template_versions');
        Schema::dropIfExists('notification_template_states');
    }
};
