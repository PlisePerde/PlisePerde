<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

use App\Models\Colour;
use App\Models\ColourSeries;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\TranslationWriter;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and changes a colour or a colour series with its texts, in one transaction (admin-colour.md).
 */
final readonly class ColourEditor
{
    private const array COLOUR_TEXTS = ['name'];

    private const array SERIES_TEXTS = ['name', 'description'];

    public function __construct(private TranslationWriter $translations, private ColourChanges $changes, private TurkishText $text, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  colour columns and `translations`
     */
    public function saveColour(?Colour $colour, array $data): Colour
    {
        $colour = DB::transaction(function () use ($colour, $data): Colour {
            $colour ??= new Colour;
            $colour->fill($this->columns($data, $colour->exists ? ['colour_hex', 'family_key', 'sort_order', 'is_active'] : ['code_key', 'colour_hex', 'family_key', 'sort_order', 'is_active']));
            $colour->colour_hex = $this->text->upper($colour->colour_hex, 'en');
            $colour->save();
            $this->translations->write($colour, (array) ($data['translations'] ?? []), self::COLOUR_TEXTS);

            return $colour;
        });

        $this->audit->record('content', 'colour_saved', 'Colour saved', ['colour' => $colour->code_key], $colour);
        $this->changes->published();

        return $colour;
    }

    /**
     * @param  array<string, mixed>  $data  series columns, `translations` and `product_ids`
     *
     * @throws ValidationException a product that already belongs to another series
     */
    public function saveSeries(?ColourSeries $series, array $data): ColourSeries
    {
        $series = DB::transaction(function () use ($series, $data): ColourSeries {
            $series ??= new ColourSeries;
            $series->fill($this->columns($data, $series->exists ? ['is_active'] : ['code_key', 'is_active']));
            $series->save();
            $this->translations->write($series, (array) ($data['translations'] ?? []), self::SERIES_TEXTS);

            if (array_key_exists('product_ids', $data)) {
                $this->members($series, array_values(array_map(intval(...), (array) $data['product_ids'])));
            }

            return $series;
        });

        $this->audit->record('content', 'colour_series_saved', 'Colour series saved', ['series' => $series->code_key], $series);
        $this->changes->published();

        return $series;
    }

    /**
     * @return array<string, mixed>
     */
    public function textsOf(Colour|ColourSeries $record): array
    {
        return $this->translations->read($record, $record instanceof Colour ? self::COLOUR_TEXTS : self::SERIES_TEXTS);
    }

    /**
     * @param  list<int>  $productIds
     */
    private function members(ColourSeries $series, array $productIds): void
    {
        $productIds = array_values(Product::query()->whereKey($productIds)->pluck('id')->map(intval(...))->all());

        if (DB::table('colour_series_products')->whereIn('product_id', $productIds)->where('colour_series_id', '<>', $series->id)->lockForUpdate()->exists()) {
            throw ValidationException::withMessages(['data.product_ids' => (string) __('colours.series.taken')]);
        }

        DB::table('colour_series_products')->where('colour_series_id', $series->id)->delete();

        foreach ($productIds as $productId) {
            DB::table('colour_series_products')->insert(['colour_series_id' => $series->id, 'product_id' => $productId]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $columns
     * @return array<string, mixed>
     */
    private function columns(array $data, array $columns): array
    {
        return array_intersect_key($data, array_flip($columns));
    }
}
