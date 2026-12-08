<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Scheduled publication (content-media.md ICR-07): a draft with `publish_at` is scheduled; the `content:publish-scheduled` task
 * publishes it when the time comes. The status values stay as they are, so no storefront query has to learn a new one.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages' => 'ix_pages_publish_at', 'posts' => 'ix_posts_publish_at'] as $name => $index) {
            Schema::table($name, function (Blueprint $table) use ($index): void {
                $table->dateTime('publish_at')->nullable();
                $table->index('publish_at', $index);
            });
        }
    }

    public function down(): void
    {
        foreach (['pages' => 'ix_pages_publish_at', 'posts' => 'ix_posts_publish_at'] as $name => $index) {
            Schema::table($name, function (Blueprint $table) use ($index): void {
                $table->dropIndex($index);
                $table->dropColumn('publish_at');
            });
        }
    }
};
