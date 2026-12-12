<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The barcode numbers (GTIN-13) of the plain pleated blinds, one per colour. Each is matched to the variant of the product by the
| product's Turkish name; a product that is not there (another catalogue) is left alone.
*/
return new class extends Migration
{
    /** @var array<string, string> */
    private const array BARCODES = [
        'Beyaz Plise Perde' => '8693363873019',
        'Ekru Plise Perde' => '8693363873026',
        'Bej Plise Perde' => '8693363873040',
        'Gri Plise Perde' => '8693363873057',
        'Koyu Gri Plise Perde' => '8693363873064',
        'Vizon Plise Perde' => '8693363873071',
        'Antrasit Plise Perde' => '8693363873088',
        'Kahverengi Plise Perde' => '8693363873095',
        'Siyah Plise Perde' => '8693363873101',
        'Bronz Plise Perde' => '8693363873118',
        'Pembe Plise Perde' => '8693363873125',
        'Kırmızı Plise Perde' => '8693363873132',
        'Turuncu Plise Perde' => '8693363873149',
    ];

    public function up(): void
    {
        foreach (self::BARCODES as $name => $barcode) {
            $productId = DB::table('product_translations')->where('locale', 'tr')->where('name', $name)->value('product_id');

            if ($productId !== null) {
                DB::table('product_variants')->where('product_id', $productId)->update(['gtin' => $barcode]);
            }
        }
    }

    public function down(): void
    {
        DB::table('product_variants')->whereIn('gtin', array_values(self::BARCODES))->update(['gtin' => null]);
    }
};
