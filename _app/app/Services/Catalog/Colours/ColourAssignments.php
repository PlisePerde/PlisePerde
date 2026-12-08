<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

use App\Models\ColourSeries;
use App\Models\Option;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Writes the colours of a product or a fabric value and the series a product belongs to (ADR-0753). The admin forms, the
 * copy of a product and the seeders all write through here.
 */
final readonly class ColourAssignments
{
    public function __construct(private ColourChanges $changes, private AuditLogger $audit) {}

    /**
     * @param  list<int>  $colourIds  in the order shown, the main colour first
     */
    public function ofProduct(Product $product, array $colourIds): void
    {
        $this->replace('product_colours', 'product_id', $product, $colourIds);
    }

    /**
     * @param  list<int>  $colourIds
     */
    public function ofOption(Option $option, array $colourIds): void
    {
        $this->replace('option_colours', 'option_id', $option, $colourIds);
    }

    /**
     * @return list<int>
     */
    public function idsOfProduct(?Product $product): array
    {
        return $this->ids('product_colours', 'product_id', $product);
    }

    /**
     * @return list<int>
     */
    public function idsOfOption(?Option $option): array
    {
        return $this->ids('option_colours', 'option_id', $option);
    }

    public function seriesOf(?Product $product): ?int
    {
        $series = $product instanceof Product ? DB::table('colour_series_products')->where('product_id', $product->id)->value('colour_series_id') : null;

        return $series === null ? null : (int) $series;
    }

    /**
     * Moves the product into a series, or out of every series.
     */
    public function toSeries(Product $product, ?int $seriesId): void
    {
        if ($this->seriesOf($product) === $seriesId) {
            return;
        }

        DB::transaction(function () use ($product, $seriesId): void {
            DB::table('colour_series_products')->where('product_id', $product->id)->delete();

            if ($seriesId !== null && ColourSeries::query()->whereKey($seriesId)->exists()) {
                DB::table('colour_series_products')->insert(['colour_series_id' => $seriesId, 'product_id' => $product->id]);
            }
        });

        $this->audit->record('content', 'product_colour_series_changed', 'Colour series of a product changed', ['product' => $product->public_id, 'series' => $seriesId], $product);
        $this->changes->published();
    }

    /**
     * @return list<int>
     */
    private function ids(string $table, string $key, ?Model $owner): array
    {
        return $owner instanceof Model ? array_values(DB::table($table)->where($key, $owner->getKey())->orderBy('sort_order')->orderBy('id')->pluck('colour_id')->map(intval(...))->all()) : [];
    }

    /**
     * @param  list<int>  $colourIds
     */
    private function replace(string $table, string $key, Model $owner, array $colourIds): void
    {
        $wanted = array_values(array_unique(array_map(intval(...), $colourIds)));
        $wanted = array_values(array_intersect($wanted, DB::table('colours')->whereIn('id', $wanted)->pluck('id')->map(intval(...))->all()));

        if ($this->ids($table, $key, $owner) === $wanted) {
            return;
        }

        DB::transaction(static function () use ($table, $key, $owner, $wanted): void {
            DB::table($table)->where($key, $owner->getKey())->delete();

            foreach ($wanted as $order => $colourId) {
                DB::table($table)->insert([$key => $owner->getKey(), 'colour_id' => $colourId, 'sort_order' => $order]);
            }
        });

        $this->audit->record('content', 'colours_assigned', 'Colours assigned', ['model' => class_basename($owner), 'key' => $owner->getKey(), 'colours' => $wanted], $owner);
        $this->changes->published();
    }
}
