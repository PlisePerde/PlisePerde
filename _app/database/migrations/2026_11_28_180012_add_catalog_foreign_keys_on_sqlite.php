<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * schema/catalog.md: the default price table of a product and the material of a variant are foreign keys on both engines. MySQL
 * has had them since `2026_11_27_960001`; SQLite gets them through the rebuild that keeps rows, indexes and CHECKs (MIG-21).
 * A row that points nowhere makes the rebuild fail and nothing changes.
 */
return new class extends Migration
{
    private const array LINKS = [
        ['table' => 'products', 'column' => 'default_price_matrix_id', 'references' => 'price_matrices'],
        ['table' => 'product_variants', 'column' => 'material_id', 'references' => 'materials'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::LINKS as $link) {
            SqliteCheckRebuilder::addForeignKey($link['table'], $link['column'], $link['references']);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (array_reverse(self::LINKS) as $link) {
            SqliteCheckRebuilder::dropForeignKey($link['table'], $link['column'], $link['references']);
        }
    }
};
