<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\ProductOptionGroup;
use App\Services\Localization\Locales;

/**
 * For product relation managers: the options of the groups assigned to the owner product, labelled "Group · Value".
 * Used on a RelationManager, whose owner record is the product.
 */
trait ListsAssignedOptions
{
    /**
     * Option lists already read in this request, by group id (0 = every assigned group): a table asks for the same list once per row.
     *
     * @var array<int, array<int, string>>
     */
    private array $optionLists = [];

    /**
     * @return array<int, string> option id => "Group · Value", optionally limited to one group
     */
    private function options(?int $groupId = null): array
    {
        $key = $groupId !== null && $groupId > 0 ? $groupId : 0;

        return $this->optionLists[$key] ??= $this->readOptions($key);
    }

    /**
     * @return array<int, string>
     */
    private function readOptions(int $groupId): array
    {
        $assigned = ProductOptionGroup::query()->where('product_id', $this->getOwnerRecord()->getKey())->pluck('option_group_id')->all();
        $locale = app(Locales::class)->default()->code;

        return Option::query()->with(['translations', 'group.translations'])->whereIn('option_group_id', $groupId > 0 ? [$groupId] : $assigned)->get()
            ->mapWithKeys(static fn (Option $option): array => [$option->id => trim(($option->group instanceof OptionGroup ? (string) ($option->group->translated('name', $locale) ?? $option->group->code_key) : '').' · '.($option->translated('name', $locale) ?? $option->value_key), ' ·')])->all();
    }
}
