<?php

declare(strict_types=1);

use App\Enums\CartStatus;
use App\Enums\ProductType;
use App\Enums\VariantStatus;
use App\Models\OptionGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A sample set is one cart line, its fabrics the line's choices (user decision 18.12.2026, spec 100 §8, ADR-0832):
 *
 * - products get a short name per language, shown before the colours of a set line ("Düz: Vizon, Beyaz");
 * - every sample set gets the variant its line is written on: no fabric of its own, signature "set", first in the set's order;
 * - a fabric without a colour takes the colour of the product it was made from (its value key is that product's Turkish address);
 * - the open carts holding a set's fabrics as separate lines hold them as one line of that set. Orders are left as they were sold.
 *
 * The short names live in `database/seeders/data/fabric-samples/sample-sets.json`.
 */
return new class extends Migration
{
    private const string SIGNATURE = 'set';

    public function up(): void
    {
        if (! Schema::hasColumn('product_translations', 'short_name')) {
            Schema::table('product_translations', static function (Blueprint $table): void {
                $table->string('short_name', 80)->nullable()->after('name');
            });
        }

        DB::transaction(function (): void {
            $this->writeShortNames();
            $sets = $this->addSetVariants();
            $this->colourTheFabrics();
            $this->joinCartLines($sets);
        });
    }

    public function down(): void
    {
        Schema::table('product_translations', static function (Blueprint $table): void {
            $table->dropColumn('short_name');
        });
    }

    private function writeShortNames(): void
    {
        /** @var array{sets: list<array{slugs: array<string, string>, locales: array<string, array<string, mixed>>}>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/fabric-samples/sample-sets.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($data['sets'] as $set) {
            $productId = DB::table('slugs')->where('locale', 'tr')->where('slug', $set['slugs']['tr'])->value('product_id');

            if ($productId === null) {
                continue;
            }

            foreach ($set['locales'] as $locale => $fields) {
                DB::table('product_translations')->where('product_id', $productId)->where('locale', $locale)->whereNull('short_name')
                    ->update(['short_name' => (string) $fields['short_name']]);
            }
        }
    }

    /**
     * @return array<int, int> sample product id => its set variant id
     */
    private function addSetVariants(): array
    {
        $sets = [];

        foreach (DB::table('products')->where('type', ProductType::FabricSample->value)->orderBy('id')->pluck('id') as $productId) {
            $productId = (int) $productId;
            $variantId = DB::table('product_variants')->where('product_id', $productId)->where('option_signature', self::SIGNATURE)->value('id');

            if ($variantId === null) {
                // The set is the product's default variant (its code on the page, in the JSON-LD and the starting price): the fabrics
                // move one place down and keep their own order.
                DB::table('product_variants')->where('product_id', $productId)->increment('sort_order');
                $variantId = DB::table('product_variants')->insertGetId([
                    'product_id' => $productId, 'sku_key' => 'NUMUNE-SET-'.$productId, 'option_signature' => self::SIGNATURE, 'fabric_option_id' => null,
                    'material_id' => null, 'base_price_minor' => 0, 'status' => VariantStatus::Active->value, 'sort_order' => 0,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $sets[$productId] = (int) $variantId;
        }

        return $sets;
    }

    private function colourTheFabrics(): void
    {
        $fabrics = DB::table('options as o')->join('option_groups as g', 'g.id', '=', 'o.option_group_id')->where('g.code_key', OptionGroup::FABRIC_CODE)
            ->whereNotExists(static fn ($query) => $query->from('option_colours')->whereColumn('option_colours.option_id', 'o.id'))
            ->get(['o.id', 'o.value_key']);

        foreach ($fabrics as $fabric) {
            $productId = DB::table('slugs')->where('locale', 'tr')->where('slug', str_replace('_', '-', (string) $fabric->value_key))->value('product_id');
            $colours = $productId === null ? [] : DB::table('product_colours')->where('product_id', $productId)->orderBy('sort_order')->orderBy('id')->pluck('colour_id')->all();

            foreach (array_values($colours) as $order => $colourId) {
                DB::table('option_colours')->insert(['option_id' => $fabric->id, 'colour_id' => $colourId, 'sort_order' => $order]);
            }
        }
    }

    /**
     * @param  array<int, int>  $sets  sample product id => its set variant id
     */
    private function joinCartLines(array $sets): void
    {
        $lines = DB::table('cart_items as i')->join('carts as c', 'c.id', '=', 'i.cart_id')->join('product_variants as v', 'v.id', '=', 'i.variant_id')
            ->where('c.status', CartStatus::Active->value)->whereIn('i.product_id', array_keys($sets))
            ->orderBy('i.cart_id')->orderBy('i.id')->get(['i.id', 'i.cart_id', 'i.product_id', 'i.configuration', 'v.fabric_option_id']);

        foreach ($lines->groupBy(static fn (object $line): string => $line->cart_id.':'.$line->product_id) as $group) {
            $fabrics = [];

            foreach ($group as $line) {
                $configuration = json_decode((string) $line->configuration, true, flags: JSON_THROW_ON_ERROR);
                $chosen = array_map(intval(...), (array) ($configuration['options'] ?? []));
                $fabrics = [...$fabrics, ...($chosen === [] && $line->fabric_option_id !== null ? [(int) $line->fabric_option_id] : $chosen)];
            }

            $first = $group->first();

            if ($first === null) {
                continue;
            }

            $fabrics = array_values(array_unique($fabrics));
            sort($fabrics);
            $document = ['product' => (int) $first->product_id, 'variant' => $sets[(int) $first->product_id], 'width_mm' => null, 'height_mm' => null, 'options' => $fabrics];

            DB::table('cart_items')->where('id', $first->id)->update([
                'variant_id' => $document['variant'], 'quantity' => 1,
                'configuration' => json_encode($document, JSON_THROW_ON_ERROR),
                'configuration_hash' => hash('sha256', json_encode($document, JSON_THROW_ON_ERROR)),
                'updated_at' => now(),
            ]);
            DB::table('cart_items')->whereIn('id', $group->skip(1)->pluck('id')->all())->delete();
        }
    }
};
