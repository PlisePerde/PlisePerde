<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

use App\Models\Colour;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cache\RequestMemo;
use App\Services\Catalog\DefaultVariant;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The one answer to "which colour is this" (ADR-0753): the product page, the structured data, the Merchant feed, the Markdown
 * mirror and the colour filter all ask here. A variant has the colours of its fabric, otherwise those of the product; a product
 * without either has none, and nothing is written about it. A colour that is switched off is not shown anywhere.
 */
final readonly class ProductColours
{
    /** The most colours Merchant Center takes for one offer, the main one first. */
    private const int FEED_COLOURS = 3;

    private const string SEPARATOR = '/';

    public function __construct(private DefaultVariant $variants, private RequestMemo $memo) {}

    /**
     * The colours given to the product itself, in their order.
     *
     * @return list<Colour>
     */
    public function own(int $productId): array
    {
        return $this->pick($this->known($productId), static fn (\stdClass $row): bool => (int) $row->source === 0);
    }

    /**
     * Every colour the product can be had in: its own and those of the fabrics it offers.
     *
     * @return list<Colour>
     */
    public function offered(int $productId): array
    {
        return $this->pick($this->known($productId), static fn (\stdClass $row): bool => true);
    }

    /**
     * The colours of one variant; without a variant, of the first active one.
     *
     * @return list<Colour>
     */
    public function forVariant(Product $product, ?ProductVariant $variant = null): array
    {
        $fabric = ($variant ?? $this->variants->of($product->id))?->fabric_option_id;

        if ($fabric !== null) {
            $known = $this->known($product->id);
            $colours = $this->pick($known, static fn (\stdClass $row): bool => (int) $row->option_id === $fabric);

            // A fabric the product no longer offers is not among the rows read above.
            if ($colours === []) {
                $colours = $this->records(array_values(DB::table('option_colours')->where('option_id', $fabric)->orderBy('sort_order')->orderBy('id')->pluck('colour_id')->map(intval(...))->all()));
            }

            if ($colours !== []) {
                return $colours;
            }
        }

        return $this->own($product->id);
    }

    /**
     * The colour label of many variants in a fixed number of queries (Merchant feed).
     *
     * @param  iterable<ProductVariant>  $variants
     * @return array<int, string> variant id => label; a variant without a named colour is left out
     */
    public function variantLabels(iterable $variants, string $locale): array
    {
        $variants = collect($variants);

        if ($variants->isEmpty()) {
            return [];
        }

        $fabrics = [];

        foreach (DB::table('option_colours')->whereIn('option_id', $variants->pluck('fabric_option_id')->filter()->unique()->values())->orderBy('sort_order')->orderBy('id')->get(['option_id', 'colour_id']) as $row) {
            $fabrics[(int) $row->option_id][] = (int) $row->colour_id;
        }

        $own = $this->ownIds(array_values($variants->pluck('product_id')->unique()->map(intval(...))->all()));
        $all = array_values(array_unique(array_merge([], ...array_values($fabrics), ...array_values($own))));
        $records = collect($this->records($all))->keyBy('id');
        $pick = static fn (array $ids): array => array_values(array_filter(array_map(static fn (int $id): ?Colour => $records->get($id), $ids)));
        $labels = [];

        foreach ($variants as $variant) {
            $colours = $pick($variant->fabric_option_id === null ? [] : ($fabrics[$variant->fabric_option_id] ?? []));
            $label = $this->label($colours === [] ? $pick($own[$variant->product_id] ?? []) : $colours, $locale);

            if ($label !== null) {
                $labels[$variant->id] = $label;
            }
        }

        return $labels;
    }

    /**
     * The offered colour ids of many products in one query.
     *
     * @param  list<int>  $productIds
     * @return array<int, list<int>> product id => active colour ids, the product's own first
     */
    public function offeredIds(array $productIds): array
    {
        $ids = [];

        foreach ($this->offeredRows($productIds, null) as $row) {
            $ids[(int) $row->product_id][] = (int) $row->colour_id;
        }

        return array_map(static fn (array $list): array => array_values(array_unique($list)), $ids);
    }

    /**
     * What the colour filter needs about the colours of many products, in the same single query (category and search
     * listings); a colour without a name in the language is left out.
     *
     * @param  list<int>  $productIds
     * @return array<int, list<array{id: int, family: string, hex: string, sort: int}>> by product id
     */
    public function listed(array $productIds, string $locale): array
    {
        $colours = [];

        foreach ($this->offeredRows($productIds, $locale) as $row) {
            $colours[(int) $row->product_id][(int) $row->colour_id] ??= ['id' => (int) $row->colour_id, 'family' => (string) $row->family_key, 'hex' => (string) $row->colour_hex, 'sort' => (int) $row->colour_sort];
        }

        return array_map(array_values(...), $colours);
    }

    /**
     * One row per product and offered colour: the product's own colours first, then those of its fabrics.
     *
     * @param  list<int>  $productIds
     * @return list<\stdClass>
     */
    private function offeredRows(array $productIds, ?string $locale): array
    {
        if ($productIds === []) {
            return [];
        }

        $named = static function (Builder $query) use ($locale): void {
            if ($locale !== null) {
                $query->whereExists(static fn (Builder $texts): Builder => $texts->from('colour_translations')->whereColumn('colour_translations.colour_id', 'colours.id')->where('colour_translations.locale', $locale));
            }
        };
        $columns = ['colours.id as colour_id', 'colours.family_key', 'colours.colour_hex', 'colours.sort_order as colour_sort', 'links.sort_order as link_sort', 'links.id as link_id'];

        $fabrics = DB::table('product_options as offered')
            ->join('options', 'options.id', '=', 'offered.option_id')
            ->join('option_colours as links', 'links.option_id', '=', 'offered.option_id')
            ->join('colours', 'colours.id', '=', 'links.colour_id')
            ->whereIn('offered.product_id', $productIds)->where('offered.is_active', true)->where('options.is_active', true)->where('colours.is_active', true)
            ->tap($named)
            ->select(['offered.product_id', ...$columns, 'offered.sort_order as offered_sort', 'offered.option_id'])->selectRaw('1 as source');

        $rows = DB::table('product_colours as links')->join('colours', 'colours.id', '=', 'links.colour_id')
            ->whereIn('links.product_id', $productIds)->where('colours.is_active', true)
            ->tap($named)
            ->select(['links.product_id', ...$columns])->selectRaw('0 as offered_sort')->selectRaw('0 as option_id')->selectRaw('0 as source')
            ->unionAll($fabrics)
            ->get()->all();

        usort($rows, static fn (\stdClass $a, \stdClass $b): int => [(int) $a->source, (int) $a->offered_sort, (int) $a->link_sort, (int) $a->link_id] <=> [(int) $b->source, (int) $b->offered_sort, (int) $b->link_sort, (int) $b->link_id]);

        return $rows;
    }

    /**
     * The names in a language, in order; a colour nobody named in that language is left out.
     *
     * @param  list<Colour>  $colours
     * @return list<string>
     */
    public function names(array $colours, string $locale): array
    {
        $names = array_map(static fn (Colour $colour): string => trim((string) $colour->translated('name', $locale)), $colours);

        return array_values(array_unique(array_filter($names, static fn (string $name): bool => $name !== '')));
    }

    /**
     * The colour as schema.org and Merchant Center write it ("White/Gray"), at most three; null without a named colour.
     *
     * @param  list<Colour>  $colours
     */
    public function label(array $colours, string $locale): ?string
    {
        $names = array_slice($this->names($colours, $locale), 0, self::FEED_COLOURS);

        return $names === [] ? null : implode(self::SEPARATOR, $names);
    }

    /**
     * Reads the colours of a whole list with one query, so asking for each of its products costs none.
     *
     * @param  list<int>  $productIds
     */
    public function primeMany(array $productIds): void
    {
        $missing = array_values(array_filter($productIds, fn (int $id): bool => ! $this->memo->has('product-colours:'.$id)));

        if ($missing === []) {
            return;
        }

        $rows = array_fill_keys($missing, []);

        foreach ($this->offeredRows($missing, null) as $row) {
            $rows[(int) $row->product_id][] = $row;
        }

        $colourIds = static fn (array $own): array => array_values(array_unique(array_map(static fn (\stdClass $row): int => (int) $row->colour_id, $own)));
        $colours = [];

        foreach ($this->records($colourIds(array_merge(...array_values($rows)))) as $colour) {
            $colours[$colour->id] = $colour;
        }

        foreach ($rows as $productId => $own) {
            $known = array_values(array_filter(array_map(static fn (int $id): ?Colour => $colours[$id] ?? null, $colourIds($own))));
            $this->memo->remember('product-colours:'.$productId, static fn (): array => ['rows' => $own, 'colours' => $known]);
        }
    }

    /**
     * The colour rows of one product and their colours, read once for everything a page says about them.
     *
     * @return array{rows: list<\stdClass>, colours: list<Colour>}
     */
    private function known(int $productId): array
    {
        return $this->memo->remember('product-colours:'.$productId, function () use ($productId): array {
            $rows = $this->offeredRows([$productId], null);

            return ['rows' => $rows, 'colours' => $this->records(array_values(array_unique(array_map(static fn (\stdClass $row): int => (int) $row->colour_id, $rows))))];
        });
    }

    /**
     * @param  array{rows: list<\stdClass>, colours: list<Colour>}  $known
     * @param  Closure(\stdClass): bool  $wanted
     * @return list<Colour> the colours of the wanted rows, in row order
     */
    private function pick(array $known, Closure $wanted): array
    {
        $byId = collect($known['colours'])->keyBy('id');
        $ids = array_unique(array_map(static fn (\stdClass $row): int => (int) $row->colour_id, array_filter($known['rows'], $wanted)));

        return array_values(array_filter(array_map(static fn (int $id): ?Colour => $byId->get($id), $ids)));
    }

    /**
     * @param  list<int>  $productIds
     * @return array<int, list<int>>
     */
    private function ownIds(array $productIds): array
    {
        $rows = DB::table('product_colours as links')->join('colours', 'colours.id', '=', 'links.colour_id')
            ->whereIn('links.product_id', $productIds)->where('colours.is_active', true)
            ->orderBy('links.sort_order')->orderBy('links.id')->get(['links.product_id', 'links.colour_id']);
        $ids = [];

        foreach ($rows as $row) {
            $ids[(int) $row->product_id][] = (int) $row->colour_id;
        }

        return $ids;
    }

    /**
     * @param  list<int>  $ids
     * @return list<Colour> the active colours in the order of the ids
     */
    private function records(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $found = Colour::query()->with('translations')->where('is_active', true)->whereKey($ids)->get()->keyBy('id');

        return array_values(array_filter(array_map(static fn (int $id): ?Colour => $found->get($id), $ids)));
    }
}
