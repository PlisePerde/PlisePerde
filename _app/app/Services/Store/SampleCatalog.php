<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Data\Media\ResponsiveImage;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cart\FabricSamples;
use App\Services\Media\ResponsiveImages;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Every fabric a sample can be ordered of (G-02): active fabric options with a sample on sale, with what the visitor
 * narrows them by.
 */
final readonly class SampleCatalog
{
    public function __construct(private FabricSamples $samples, private ResponsiveImages $images) {}

    /**
     * Each fabric names the set it belongs to (`set`, the sample product's id, ADR-0832); a fabric two sets carry belongs to the older.
     *
     * @return list<array{key: string, name: string, colour: string|null, image: ResponsiveImage|null, light: string|null, family: string|null, set: int}>
     */
    public function fabrics(string $locale): array
    {
        if (! $this->samples->enabled()) {
            return [];
        }

        $setOf = [];
        $offered = ProductVariant::query()->where('status', VariantStatus::Active->value)
            ->whereIn('product_id', Product::query()->select('id')->where('type', ProductType::FabricSample)->where('status', PublicationStatus::Published))
            ->whereNotNull('fabric_option_id')->orderBy('product_id')->orderBy('id')->get(['fabric_option_id', 'product_id']);

        foreach ($offered as $variant) {
            $setOf[(int) $variant->fabric_option_id] ??= (int) $variant->product_id;
        }

        return array_values(Option::query()->with(['translations', 'media'])->whereIn('id', array_keys($setOf))->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (Option $fabric) use ($locale, $setOf): array {
                $swatch = $fabric->getFirstMedia(Option::SWATCH_COLLECTION);

                return [
                    'key' => $fabric->value_key,
                    'name' => (string) ($fabric->translatedOrDefault('name', $locale) ?? $fabric->value_key),
                    'colour' => $fabric->colour_hex,
                    'image' => $swatch instanceof Media ? $this->images->for($swatch) : null,
                    'light' => $fabric->light_transmission_key?->value,
                    'family' => $fabric->colour_family_key?->value,
                    'set' => $setOf[$fabric->id],
                ];
            })->all());
    }
}
