<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The customs tariff code (GTİP) of every plain pleated blind: 6303.92.90.00.12, stored as digits (the customs data the carriers read
| takes digits only) and printed with its dots on the product page.
*/
return new class extends Migration
{
    private const string CODE = '630392900012';

    private const string CATEGORY_NAME = 'Düz Plise Perde';

    public function up(): void
    {
        $categoryIds = DB::table('category_translations')->where('locale', 'tr')->where('name', self::CATEGORY_NAME)->pluck('category_id');

        $productIds = DB::table('category_product')->whereIn('category_id', $categoryIds)->pluck('product_id');

        DB::table('products')->whereIn('id', $productIds)->update(['hs_code' => self::CODE]);
    }

    public function down(): void
    {
        DB::table('products')->where('hs_code', self::CODE)->update(['hs_code' => null]);
    }
};
