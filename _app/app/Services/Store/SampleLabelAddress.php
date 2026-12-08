<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;

/**
 * Where a fabric sample's label leads (G-04): the first published product sold in that fabric, in the shop's own language,
 * or the sample page while there is none.
 */
final readonly class SampleLabelAddress
{
    public function __construct(private Locales $locales, private ContentUrl $urls, private StorePages $pages, private GeneralSettings $general) {}

    public function for(Option $fabric): string
    {
        $locale = $this->locales->default()->code;
        $productId = Product::query()->where('status', PublicationStatus::Published)->where('type', '!=', ProductType::FabricSample)
            ->whereIn('id', ProductOption::query()->select('product_id')->where('option_id', $fabric->id)->where('is_active', true))
            ->orderBy('id')->value('id');
        $slug = is_numeric($productId) ? Slug::valueOf('product_id', (int) $productId, $locale) : '';

        return $slug === '' ? rtrim($this->general->site_url, '/').$this->pages->url('samples', locale: $locale, absolute: false) : $this->urls->absolute($slug, $locale);
    }
}
