<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * G-08: the room a blind is for, typed by staff on a quick order, so the workshop and the installer can tell lines apart.
 */
return new class extends Migration
{
    private const array TABLES = ['cart_items', 'order_items'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('room_label', 120)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('room_label');
            });
        }
    }
};
