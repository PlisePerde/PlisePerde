<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of active and default languages (docs/04-database/schema/core.md "locales").
 * The default row carries default_key = 'default' so a unique index allows exactly one default.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->createOnSqlite();

            return;
        }

        Schema::create('locales', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->collation('utf8mb4_0900_bin');
            $table->string('language_tag', 16)->collation('utf8mb4_0900_bin');
            $table->string('name', 64);
            $table->boolean('is_default')->default(false);
            $table->string('default_key', 16)->nullable()->collation('utf8mb4_0900_bin');
            $table->boolean('is_active')->default(true);
            $table->smallInteger('sort_order')->unsigned();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code', 'uq_locales_code');
            $table->unique('language_tag', 'uq_locales_language_tag');
            $table->unique('default_key', 'uq_locales_default');
        });

        foreach ($this->checks() as $name => $expression) {
            DB::statement("ALTER TABLE locales ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('locales');
    }

    /**
     * SQLite cannot add CHECK constraints after creation (MIG-08), so the table is created with raw SQL.
     */
    private function createOnSqlite(): void
    {
        $checks = '';

        foreach ($this->checks() as $name => $expression) {
            $checks .= ",\n    CONSTRAINT {$name} CHECK ({$expression})";
        }

        DB::statement(<<<SQL
            CREATE TABLE locales (
                id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
                code VARCHAR(10) NOT NULL,
                language_tag VARCHAR(16) NOT NULL,
                name VARCHAR(64) NOT NULL,
                is_default INTEGER NOT NULL DEFAULT 0,
                default_key VARCHAR(16) NULL,
                is_active INTEGER NOT NULL DEFAULT 1,
                sort_order SMALLINT NOT NULL,
                created_at DATETIME NULL,
                updated_at DATETIME NULL,
                CONSTRAINT uq_locales_code UNIQUE (code),
                CONSTRAINT uq_locales_language_tag UNIQUE (language_tag),
                CONSTRAINT uq_locales_default UNIQUE (default_key){$checks}
            )
            SQL);
    }

    /**
     * @return array<string, string> constraint name => expression
     */
    private function checks(): array
    {
        return [
            'ck_locales_is_default' => 'is_default IN (0, 1)',
            'ck_locales_is_active' => 'is_active IN (0, 1)',
            'ck_locales_default_key' => "(is_default = 1 AND default_key = 'default') OR (is_default = 0 AND default_key IS NULL)",
            'ck_locales_default_active' => 'is_default = 0 OR is_active = 1',
            'ck_locales_sort_order' => 'sort_order >= 0',
            'ck_locales_code_length' => 'length(code) BETWEEN 2 AND 10',
        ];
    }
};
