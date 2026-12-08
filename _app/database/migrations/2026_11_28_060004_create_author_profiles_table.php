<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The short biography of a blog author per language (content-media.md ICR-17); shown on the author page.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('author_profiles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('bio', 600);
            $table->datetimes();

            $table->unique(['user_id', 'locale'], 'uq_author_profiles_user_locale');
            $table->foreign('user_id', 'fk_author_profiles_user')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('locale', 'fk_author_profiles_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('author_profiles');
    }
};
