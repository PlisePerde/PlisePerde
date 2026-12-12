<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes the schema documents list and no migration built: user lists, the abandoned cart candidates and the audit log history of
 * one subject or one actor. The unique index of `users.email` also gets its explicit name (MIG-05), and a system page keeps one
 * address per language (SCR-03).
 */
return new class extends Migration
{
    private const array INDEXES = [
        'users' => ['ix_users_created' => ['created_at', 'id'], 'ix_users_group' => ['customer_group_id', 'id']],
        'carts' => ['ix_carts_status_updated' => ['status', 'updated_at', 'id']],
        'activity_log' => ['ix_activity_log_subject' => ['subject_type', 'subject_id', 'created_at'], 'ix_activity_log_causer' => ['causer_type', 'causer_id', 'created_at']],
    ];

    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->renameIndex('users_email_unique', 'uq_users_email');
        });

        Schema::table('slugs', static function (Blueprint $table): void {
            $table->unique(['route_key', 'locale'], 'uq_slugs_route_locale');
        });

        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, static function (Blueprint $table) use ($indexes): void {
                foreach ($indexes as $index => $columns) {
                    $table->index($columns, $index);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->renameIndex('uq_users_email', 'users_email_unique');
        });

        Schema::table('slugs', static function (Blueprint $table): void {
            $table->dropUnique('uq_slugs_route_locale');
        });

        // MySQL lets the composite index carry the group foreign key; give the key an index of its own before dropping it.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            Schema::table('users', static function (Blueprint $table): void {
                $table->index('customer_group_id', 'fk_users_customer_group');
            });
        }

        foreach (self::INDEXES as $name => $indexes) {
            Schema::table($name, static function (Blueprint $table) use ($indexes): void {
                foreach (array_keys($indexes) as $index) {
                    $table->dropIndex($index);
                }
            });
        }
    }
};
