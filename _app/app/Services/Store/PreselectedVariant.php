<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\VariantStatus;
use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The variant an address chooses with the wizard's own query names (`?secim[fabric]=blackout`), as the Merchant feed links do:
 * the active variant whose fabric is one of the chosen values. Without such a choice the page shows the default variant.
 */
final class PreselectedVariant
{
    public function for(Product $product, string $locale, Request $request): ?ProductVariant
    {
        $names = config()->array('wizard.query')[$locale] ?? config()->array('wizard.query')['tr'];
        $choices = $request->query((string) $names['choices']);

        if (! is_array($choices)) {
            return null;
        }

        $chosen = [];

        foreach ($choices as $group => $value) {
            if (is_string($group) && is_string($value)) {
                $chosen[] = [$group, $value];
            }
        }

        if ($chosen === []) {
            return null;
        }

        $optionIds = Option::query()->where(static function (Builder $any) use ($chosen): void {
            foreach ($chosen as [$group, $value]) {
                $any->orWhere(static fn (Builder $pair) => $pair->where('value_key', $value)->whereHas('group', static fn (Builder $owner) => $owner->where('code_key', $group)));
            }
        })->pluck('id')->all();

        return ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active->value)->whereIn('fabric_option_id', $optionIds)->orderBy('sort_order')->orderBy('id')->first();
    }
}
