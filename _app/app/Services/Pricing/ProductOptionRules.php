<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ProductType;
use App\Models\OptionGroup;
use App\Models\OptionRule;
use App\Models\Product;
use App\Models\ProductOptionGroup;
use App\Services\Cache\RequestMemo;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;

/**
 * The option rules and required option groups of a product, read once per request: the cart, the wizard and the product page
 * validate the same product many times while one page is built (ADR-0120). A write in the same request empties the memo.
 */
final readonly class ProductOptionRules
{
    public function __construct(private RequestMemo $memo, private PricingReads $reads) {}

    /**
     * Active rules that apply to every product or to this one.
     *
     * @return Collection<int, OptionRule>
     */
    public function for(Product $product): Collection
    {
        return $this->memo->remember('option-rules:'.$product->id, fn (): Collection => $this->reads->optionRules($product->id));
    }

    /**
     * @return BaseCollection<int, ProductOptionGroup>
     */
    public function requiredGroups(Product $product): BaseCollection
    {
        return $this->memo->remember('option-required-groups:'.$product->id, function () use ($product): BaseCollection {
            $skipped = [...$this->inactiveGroupIds(), ...$this->groupsFixedByVariant($product)];

            return $this->reads->groupLinks($product->id)->filter(static fn (ProductOptionGroup $link): bool => $link->is_required && ! in_array($link->option_group_id, $skipped, true))->values();
        });
    }

    /**
     * A fabric sample is bound to its fabric by the variant itself, so the fabric group is never a choice the buyer makes.
     *
     * @return list<int>
     */
    private function groupsFixedByVariant(Product $product): array
    {
        if ($product->type !== ProductType::FabricSample) {
            return [];
        }

        return array_values(array_map(intval(...), OptionGroup::query()->where('code_key', OptionGroup::FABRIC_CODE)->pluck('id')->all()));
    }

    /**
     * A switched-off option group is sold nowhere: its values are refused and it is never required.
     *
     * @return list<int>
     */
    public function inactiveGroupIds(): array
    {
        return $this->memo->remember('inactive-option-groups', static fn (): array => array_values(array_map(intval(...), OptionGroup::query()->where('is_active', false)->pluck('id')->all())));
    }
}
