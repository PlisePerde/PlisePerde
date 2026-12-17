<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Models\OptionGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A fabric names the made-to-measure product it is sold as (user decision 18.12.2026, ADR-0834): a sample set then tells search
 * engines which products its free fabrics decide (`isRelatedTo`), and the admin sees and edits the link on the fabric.
 *
 * The fabrics made from a product carry that product's Turkish address as their value key (FabricSampleCatalogSeeder); one cut
 * short at 64 characters is found by the product's Turkish name instead. A fabric that matches neither stays without a product.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('options', 'source_product_id')) {
            Schema::table('options', static function (Blueprint $table): void {
                $table->foreignId('source_product_id')->nullable()->after('option_group_id')->constrained('products')->nullOnDelete();
            });
        }

        $group = DB::table('option_groups')->where('code_key', OptionGroup::FABRIC_CODE)->value('id');

        if ($group === null) {
            return;
        }

        $fabrics = DB::table('options')->where('option_group_id', $group)->whereNull('source_product_id')->get(['id', 'value_key']);

        foreach ($fabrics as $fabric) {
            $product = $this->productOf((int) $fabric->id, (string) $fabric->value_key);

            if ($product !== null) {
                DB::table('options')->where('id', $fabric->id)->update(['source_product_id' => $product]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('options', 'source_product_id')) {
            Schema::table('options', static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('source_product_id');
            });
        }
    }

    private function productOf(int $optionId, string $valueKey): ?int
    {
        $madeToMeasure = DB::table('products')->where('type', ProductType::MadeToMeasure->value)->select('id');
        $bySlug = DB::table('slugs')->where('locale', 'tr')->where('slug', str_replace('_', '-', $valueKey))->whereIn('product_id', $madeToMeasure)->value('product_id');

        if ($bySlug !== null) {
            return (int) $bySlug;
        }

        $name = DB::table('option_translations')->where('option_id', $optionId)->where('locale', 'tr')->value('name');
        $ids = $name === null ? [] : DB::table('product_translations')->where('locale', 'tr')->where('name', $name)->whereIn('product_id', $madeToMeasure)->pluck('product_id')->all();

        return count($ids) === 1 ? (int) $ids[0] : null;
    }
};
