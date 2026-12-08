<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * VAT rates per zone, tax class and validity period (rates are never seeded, SED-08).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('zone_tax_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('zone_id');
            $table->unsignedBigInteger('tax_class_id');
            $table->string('tax_code', 32)->default('vat');
            $table->unsignedInteger('rate_numerator');
            $table->unsignedInteger('rate_denominator');
            $table->dateTime('valid_from');
            $table->dateTime('valid_until')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique(['zone_id', 'tax_class_id', 'valid_from'], 'uq_ztax_zone_class_from');
            $table->foreign('zone_id', 'fk_ztax_zone')->references('id')->on('zones')->restrictOnDelete();
            $table->foreign('tax_class_id', 'fk_ztax_class')->references('id')->on('tax_classes')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_ztax_user')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_zone_tax_rules_rate' => 'rate_numerator >= 0 AND rate_denominator > 0',
            'ck_zone_tax_rules_range' => 'valid_until IS NULL OR valid_until > valid_from',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_tax_rules');
    }
};
