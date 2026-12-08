<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductOption;
use App\Services\Content\RichText;
use Illuminate\Database\Eloquent\Builder;

/**
 * "Which blind suits me?" (K-08): one question per feature group the shop defines, and the published products that carry
 * every chosen answer. A question and an answer exist only while a published product carries them.
 */
final readonly class ProductFinder
{
    public const int RESULTS = 12;

    public function __construct(private NewArrivals $cards) {}

    /**
     * @return list<array{id: int, name: string, help: string|null, options: array<int, string>}>
     */
    public function questions(string $locale): array
    {
        $carried = ProductOption::query()->select('option_id')->where('is_active', true)->whereIn('product_id', Product::query()->select('id')->where('status', PublicationStatus::Published));
        $groups = OptionGroup::query()->with('translations')->where('is_feature_only', true)->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $options = Option::query()->with('translations')->whereIn('option_group_id', $groups->modelKeys())->where('is_active', true)->whereIn('id', $carried)->orderBy('sort_order')->orderBy('id')->get()->groupBy('option_group_id');
        $questions = [];

        foreach ($groups as $group) {
            $name = $group->translated('name', $locale);
            $answers = [];

            foreach ($options->get($group->id) ?? [] as $option) {
                $label = $option->translated('name', $locale);

                if (is_string($label) && $label !== '') {
                    $answers[$option->id] = $label;
                }
            }

            if (is_string($name) && $answers !== []) {
                $help = $group->translated('help_text', $locale);
                $questions[] = ['id' => $group->id, 'name' => $name, 'help' => RichText::plain(is_string($help) ? $help : null) ?: null, 'options' => $answers];
            }
        }

        return $questions;
    }

    /**
     * @param  list<int>  $optionIds  one chosen answer per question
     * @return list<array<string, mixed>> product cards
     */
    public function matches(array $optionIds, string $locale): array
    {
        $query = Product::query()->where('status', PublicationStatus::Published);

        foreach ($optionIds as $optionId) {
            $query->whereIn('id', static fn (Builder|\Illuminate\Database\Query\Builder $carrying) => $carrying->from('product_options')->select('product_id')->where('option_id', $optionId)->where('is_active', true));
        }

        return $this->cards->forProducts($query->newestFirst()->limit(self::RESULTS * 2)->get(), $locale, self::RESULTS);
    }
}
