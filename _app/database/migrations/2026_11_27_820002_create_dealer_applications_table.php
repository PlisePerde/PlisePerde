<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dealer applications sent through the public form (docs/03-domain/b2b.md B2B-05, ADR-0083). Personal data. Staff approve
 * (the applicant joins the dealer group) or reject; the decision, its maker and its time stay on the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('dealer_applications', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_dealer_applications_public_id');
            $table->string('company_name', 150);
            $table->string('contact_name', 150);
            $table->string('email', 254);
            $table->string('phone', 16);
            $table->string('tax_number', 20)->nullable();
            $table->string('city', 100)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 10);
            $table->string('status', 32)->default('new');
            $table->string('decision_note', 500)->nullable();
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->unsignedBigInteger('customer_user_id')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->dateTime('received_at');
            $table->datetimes();

            $table->index(['status', 'received_at'], 'ix_dealer_applications_status');
            $table->foreign('decided_by_user_id', 'fk_dealer_applications_decider')->references('id')->on('users')->nullOnDelete();
            $table->foreign('customer_user_id', 'fk_dealer_applications_customer')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_dealer_applications_status' => "status IN ('new', 'approved', 'rejected')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dealer_applications');
    }
};
