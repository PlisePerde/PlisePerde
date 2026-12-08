<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The quote module is gone (ADR-0713), so the appointment outcome "quote given" has no meaning any more (ADR-0724). A visit that
 * ended with it led to no order, so its outcome becomes "no sale" (the owner's decision): it stays a completed visit and staff may
 * correct the outcome later. Data step only; the CHECK is narrowed by Z302 in a later deploy. The old value cannot be restored for
 * the rows it was moved on, so down() leaves them as they are (nothing wrong comes back).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('appointments')->where('outcome', 'quote_given')->update(['outcome' => 'no_sale']);
    }

    public function down(): void
    {
        // Intentionally empty: which visits ended with "quote given" is not recorded anywhere, and re-adding the value would only re-create a retired meaning.
    }
};
