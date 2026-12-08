<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The measurement review screen is gone (CK-012): the installation team's sizes are written straight onto the order lines when the
 * visit closes, so the review tables, their foreign keys and the screen's permission rows are deleted together with every grant of them.
 * The tables are dropped for good; `down()` cannot bring the reviews back.
 *
 * Contract step: 2026_11_30_300004_add_three_point_sizes_to_measurement_review_items.php
 */
return new class extends Migration
{
    /** @var list<string> the migrations that built the review tables, in order */
    private const array REVIEW_MIGRATIONS = [
        '2026_11_27_080001_create_measurement_review_tables',
        '2026_11_29_140001_add_consent_and_hold_to_measurement_reviews',
        '2026_11_30_300004_add_three_point_sizes_to_measurement_review_items',
    ];

    public function up(): void
    {
        Schema::dropIfExists('measurement_review_items');
        Schema::dropIfExists('measurement_reviews');

        $ids = DB::table('permissions')->where('name', 'like', '%:MeasurementReview')->pluck('id')->all();

        if ($ids !== []) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }

    /** The original migrations bring back the empty tables so the chain rolls back on a development database; the reviews stay gone. */
    public function down(): void
    {
        foreach (self::REVIEW_MIGRATIONS as $file) {
            (require database_path('migrations/'.$file.'.php'))->up();
        }
    }
};
