<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TD-229: a deduction staff take off the refund of a return (a service fee, a settled discount for a wrong measure), with the
 * reason written down. Zero means the whole value of the returned lines is paid back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->bigInteger('refund_deduction_minor')->default(0);
            $table->string('refund_deduction_note', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->dropColumn(['refund_deduction_minor', 'refund_deduction_note']);
        });
    }
};
