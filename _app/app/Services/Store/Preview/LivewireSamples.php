<?php

declare(strict_types=1);

namespace App\Services\Store\Preview;

use App\Models\Category;
use App\Services\Store\StoreIconInventory;

/**
 * The mount parameters each storefront Livewire component needs to draw on a page of its own, from sample records.
 */
final readonly class LivewireSamples
{
    /** A view such as offer-strip-placeholder is the loading state of a lazy component, not a component of its own. */
    private const string PLACEHOLDER_SUFFIX = '-placeholder';

    /** Views whose component is registered under another name. */
    private const array COMPONENT_OF_VIEW = ['product-finder' => 'product-finder-page'];

    /** How long a sample review link stays valid. */
    private const int REVIEW_LINK_DAYS = 7;

    public function __construct(private StoreIconInventory $inventory) {}

    /**
     * @return list<string> every storefront Livewire component, by its name after `store.`
     */
    public function names(): array
    {
        $views = array_filter(
            $this->inventory->livewireComponents(),
            static fn (string $name): bool => ! str_ends_with($name, self::PLACEHOLDER_SUFFIX),
        );

        return array_values(array_map(static fn (string $view): string => self::COMPONENT_OF_VIEW[$view] ?? $view, $views));
    }

    /**
     * @return array<string, mixed>
     */
    public function params(string $name, SampleRecords $sample): array
    {
        return match ($name) {
            'appointment-form' => ['kind' => (string) config()->array('appointments.public_kinds')[0]],
            'category-page' => $this->categoryParams($sample),
            'saved-products' => ['kind' => 'favorites'],
            'cookie-consent' => ['inline' => true],
            'mini-cart' => ['phone' => true],
            'search-box' => ['deferPopular' => false],
            'bank-transfer-receipt-form', 'create-account-offer', 'order-cancel-panel', 'order-documents',
            'order-documents-panel', 'order-return-panel', 'order-service-panel' => ['orderId' => $sample->order()->id],
            'review-form', 'store-review-form' => [
                'orderId' => $sample->order()->id,
                'expires' => now()->addDays(self::REVIEW_LINK_DAYS)->getTimestamp(),
            ],
            'offer-strip' => ['productId' => $sample->product()->id, 'lazy' => false],
            'product-question-form' => ['productId' => $sample->product()->id, 'lazy' => false],
            'product-questions', 'product-reviews', 'product-wizard', 'simple-add-to-cart' => ['productId' => $sample->product()->id],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryParams(SampleRecords $sample): array
    {
        $category = $sample->product()->categories()->first() ?? Category::query()->orderBy('id')->firstOrFail();

        return ['categoryId' => $category->id, 'basePath' => '/'.($category->translation(app()->getLocale())->slug ?? '').'/'];
    }
}
