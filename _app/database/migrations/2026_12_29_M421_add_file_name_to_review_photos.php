<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A review photo is served at /media/reviews/{file_name} (a readable name like beyaz-plise-perde-musteri-fotografi.webp) instead of its
 * 26-letter id. Photos stored before keep a name made from their id, so no address stops working: the old id address redirects.
 */
return new class extends Migration
{
    /** The letters of a ULID (Crockford's alphabet) in both cases: ASCII only, so no locale can change them. */
    private const string ULID_UPPER = 'ABCDEFGHJKMNPQRSTVWXYZ';

    private const string ULID_LOWER = 'abcdefghjkmnpqrstvwxyz';

    public function up(): void
    {
        Schema::table('review_photos', function (Blueprint $table): void {
            $table->string('file_name', 160)->nullable();
        });

        foreach (DB::table('review_photos')->get(['id', 'public_id']) as $photo) {
            DB::table('review_photos')->where('id', $photo->id)->update(['file_name' => strtr((string) $photo->public_id, self::ULID_UPPER, self::ULID_LOWER).'.webp']);
        }

        Schema::table('review_photos', function (Blueprint $table): void {
            $table->string('file_name', 160)->nullable(false)->change();
            $table->unique('file_name', 'uq_review_photos_file_name');
        });
    }

    public function down(): void
    {
        Schema::table('review_photos', function (Blueprint $table): void {
            $table->dropUnique('uq_review_photos_file_name');
            $table->dropColumn('file_name');
        });
    }
};
