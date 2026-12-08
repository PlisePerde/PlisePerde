<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Review state of content translations (translation.md CEV-14, CEV-22, CEV-32; multilingual.md DIL-08): product and category
 * translations say whether they are published in their language (existing rows stay published) and hold an unapproved AI
 * draft beside the live text; every reviewed content translation remembers that its main-language source changed.
 */
return new class extends Migration
{
    private const array CATALOG = ['product_translations', 'category_translations'];

    private const array ALL = ['product_translations', 'category_translations', 'page_translations', 'post_translations'];

    public function up(): void
    {
        foreach (self::CATALOG as $name) {
            $this->addReadyColumn($name);

            Schema::table($name, function (Blueprint $table): void {
                $table->mediumText('description_draft')->nullable();
            });
        }

        foreach (self::ALL as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dateTime('source_changed_at')->nullable();
                $table->dateTime('ai_drafted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::ALL as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['source_changed_at', 'ai_drafted_at']);
            });
        }

        foreach (self::CATALOG as $name) {
            if (DB::getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE {$name} DROP CHECK ck_{$name}_ready");
            }

            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['is_ready', 'description_draft']);
            });
        }
    }

    private function addReadyColumn(string $name): void
    {
        $check = "CONSTRAINT ck_{$name}_ready CHECK (is_ready IN (0, 1))";

        if (DB::getDriverName() === 'sqlite') {
            // SQLite takes a CHECK only together with the column it is added with (MIG-08).
            DB::statement("ALTER TABLE {$name} ADD COLUMN is_ready INTEGER NOT NULL DEFAULT 1 {$check}");

            return;
        }

        Schema::table($name, function (Blueprint $table): void {
            $table->boolean('is_ready')->default(true);
        });

        DB::statement("ALTER TABLE {$name} ADD {$check}");
    }
};
