<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The optional video of a campaign area, a file under the public content folder (A-02). Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', static fn (Blueprint $table) => $table->string('video_path', 255)->nullable());
    }

    public function down(): void
    {
        Schema::table('banners', static fn (Blueprint $table) => $table->dropColumn('video_path'));
    }
};
