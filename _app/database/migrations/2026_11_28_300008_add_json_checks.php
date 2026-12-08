<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every JSON column has a size limit, and on SQLite also a validity CHECK (DBC-38); MySQL's JSON type already refuses invalid
 * documents. The default limit is 64 KiB. Columns that carry written content, a forwarded document or a whole package record have
 * the larger limit listed here and in docs/04-database/conventions.md.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const int SNAPSHOT = 65536;

    private const int DOCUMENT = 1048576;

    /** A purchase order mail travels through the outbox with its PDF. */
    private const int ATTACHMENT = 16777216;

    private const array LIMITS = [
        'activity_log' => ['attribute_changes' => self::DOCUMENT, 'properties' => self::DOCUMENT],
        'ai_generations' => ['warnings' => self::SNAPSHOT],
        'appointments' => ['address_snapshot' => self::SNAPSHOT],
        'back_in_stock_subscriptions' => ['configuration' => self::SNAPSHOT],
        'cart_items' => ['configuration' => self::SNAPSHOT],
        'delivery_confirmations' => ['checklist_snapshot' => self::SNAPSHOT],
        'measurement_review_items' => ['original_line' => self::SNAPSHOT, 'previous_cut_sheet' => self::SNAPSHOT],
        'media' => ['custom_properties' => self::SNAPSHOT, 'generated_conversions' => self::SNAPSHOT, 'manipulations' => self::SNAPSHOT, 'responsive_images' => self::DOCUMENT],
        'order_items' => ['options_snapshot' => self::SNAPSHOT, 'price_breakdown_snapshot' => self::SNAPSHOT, 'production_snapshot' => self::SNAPSHOT, 'warranty_snapshot' => self::SNAPSHOT],
        'outbox_messages' => ['payload' => self::ATTACHMENT],
        'page_translations' => ['content_blocks' => self::DOCUMENT],
        'payment_webhook_events' => ['verified_payload' => self::DOCUMENT],
        'post_translations' => ['content_blocks' => self::DOCUMENT],
        'price_change_batches' => ['option_group_ids' => self::SNAPSHOT, 'product_ids' => self::DOCUMENT],
        'privacy_requests' => ['erasure_scope_snapshot' => self::SNAPSHOT],
        'production_jobs' => ['cut_sheet_snapshot' => self::SNAPSHOT],
        'quote_items' => ['configuration' => self::SNAPSHOT],
        'seo_metadata' => ['schema_override' => self::SNAPSHOT],
        'settings' => ['payload' => self::DOCUMENT],
        'webhook_events' => ['verified_payload' => self::DOCUMENT],
    ];

    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        foreach (self::LIMITS as $table => $columns) {
            $checks = [];

            foreach ($columns as $column => $bytes) {
                $checks["ck_{$table}_{$column}_json"] = $sqlite
                    ? "{$column} IS NULL OR (json_valid({$column}) AND length(CAST({$column} AS BLOB)) <= {$bytes})"
                    : "{$column} IS NULL OR JSON_STORAGE_SIZE({$column}) <= {$bytes}";
            }

            if ($sqlite) {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }

    public function down(): void
    {
        foreach (self::LIMITS as $table => $columns) {
            $names = array_map(static fn (string $column): string => "ck_{$table}_{$column}_json", array_keys($columns));

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, $names);

                continue;
            }

            // A check can be absent: a table a later migration dropped (the measurement review tables, Z101) comes back without it.
            $present = DB::table('information_schema.TABLE_CONSTRAINTS')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')->pluck('CONSTRAINT_NAME')->all();

            foreach (array_intersect($names, $present) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }
};
