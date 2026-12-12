<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every coloured blind its manufacturer part number, built from the stock code: `{series}-{type}-{colour}-{number}`, the number
 * being the stock code's number padded to three digits (stock code FORTE-2, ecru pleated blind: FORTE-PLS-EKR-002). The white pleated
 * blind's earlier `FNT-PLS-BYZ-001` becomes `FORTE-PLS-BYZ-001`; a number somebody typed for another product is never replaced.
 */
return new class extends Migration
{
    /** @var array<string, string> Turkish colour word of the product address => three-letter colour code */
    private const array COLOURS = [
        'beyaz' => 'BYZ', 'ekru' => 'EKR', 'bej' => 'BEJ', 'gri' => 'GRI', 'koyu-gri' => 'KGR', 'vizon' => 'VZN', 'antrasit' => 'ANT',
        'kahverengi' => 'KHV', 'siyah' => 'SYH', 'bronz' => 'BRZ', 'pembe' => 'PMB', 'kirmizi' => 'KRM', 'turuncu' => 'TRN',
    ];

    /** @var array<string, string> product address ending => type code */
    private const array TYPES = ['-plise-perde' => 'PLS', '-honeycomb-perde' => 'HNC'];

    public function up(): void
    {
        $variants = DB::table('product_variants')
            ->join('slugs', fn ($join) => $join->on('slugs.product_id', '=', 'product_variants.product_id')->where('slugs.locale', 'tr'))
            ->get(['product_variants.id', 'product_variants.sku_key', 'product_variants.mpn', 'slugs.slug']);

        foreach ($variants as $variant) {
            $code = $this->code((string) $variant->slug, (string) $variant->sku_key);

            if ($code === null || ! in_array($variant->mpn, [null, '', 'FNT-PLS-BYZ-001'], true)) {
                continue;
            }

            DB::table('product_variants')->where('id', $variant->id)->update(['mpn' => $code, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // The earlier part numbers were placeholders; nothing is restored.
    }

    private function code(string $slug, string $stockCode): ?string
    {
        foreach (self::TYPES as $ending => $type) {
            if (! str_ends_with($slug, $ending)) {
                continue;
            }

            $colour = self::COLOURS[substr($slug, 0, -strlen($ending))] ?? null;

            if ($colour === null || preg_match('/^([A-Z]+)-(\d+)$/', $stockCode, $match) !== 1) {
                return null;
            }

            return $match[1].'-'.$type.'-'.$colour.'-'.str_pad($match[2], 3, '0', STR_PAD_LEFT);
        }

        return null;
    }
};
