<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CK-028: the send log shows which version of the staff text an e-mail carried (null = the default text), so a complaint about
 * a message can be traced to the text that was in use.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('template_version')->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->dropColumn('template_version');
        });
    }
};
