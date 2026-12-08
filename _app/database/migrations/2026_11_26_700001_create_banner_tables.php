<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campaign areas shown on the storefront (docs/04-database/schema/content.md §1, design brief 7.1) and their per-language
 * texts. The image lives in the media library; a language-specific image overrides the shared one (SCN-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_banners_public_id');
            $table->string('placement_key', 32)->default('home_campaign');
            $table->boolean('is_active')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->datetimes();

            $table->index(['placement_key', 'is_active', 'sort_order'], 'ix_banners_placement');
        }, [
            'ck_banners_placement' => "placement_key IN ('home_campaign')",
            'ck_banners_period' => 'ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at',
        ]);

        CheckedTable::create('banner_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('banner_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('eyebrow', 80)->nullable();
            $table->string('title', 160);
            $table->text('body')->nullable();
            $table->string('primary_label', 60)->nullable();
            $table->string('primary_url', 2048)->nullable();
            $table->string('secondary_label', 60)->nullable();
            $table->string('secondary_url', 2048)->nullable();
            $table->string('image_alt', 160)->nullable();
            $table->boolean('is_ready')->default(false);
            $table->datetimes();

            $table->unique(['banner_id', 'locale'], 'uq_banner_translations_banner_locale');
            $table->foreign('banner_id', 'fk_banner_translations_banner')->references('id')->on('banners')->cascadeOnDelete();
            $table->foreign('locale', 'fk_banner_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_translations');
        Schema::dropIfExists('banners');
    }
};
