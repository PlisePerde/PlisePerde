<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\OptionRuleKind;
use App\Exceptions\Catalog\OptionRuleRefused;
use App\Models\Option;
use App\Models\OptionRule;
use App\Models\Product;
use App\Services\Cache\RequestMemo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The only writer of compatibility rules (KAT-21…KAT-24): fields a kind does not use are emptied (database CHECKs), and a rule that
 * repeats or contradicts another one, or that makes the product unbuyable, is refused with the field to correct.
 */
final readonly class OptionRuleWriter
{
    /** @var list<string> */
    public const array TARGET_KINDS = ['requires', 'excludes', 'visible_when'];

    /** @var list<string> */
    public const array PINNED_KINDS = ['requires', 'excludes'];

    /** @var list<string> */
    public const array SIZE_KINDS = ['dimension_min', 'dimension_max'];

    public function __construct(private OptionRuleConsistency $consistency, private RequestMemo $memo) {}

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws OptionRuleRefused
     */
    public function save(Product $product, OptionRule $rule, array $data): OptionRule
    {
        $values = $this->values($product, $data);
        $this->assertTargetGroup($values);
        $this->assertNotRepeated($rule, $values);
        $this->assertNoContradiction($rule, $values);

        return DB::transaction(function () use ($product, $rule, $values): OptionRule {
            // Rules of one product are written one at a time, so two saves cannot lock a combination together.
            Product::query()->whereKey($product->id)->lockForUpdate()->first();
            $this->memo->flush();
            $before = $this->consistency->problems($product);
            $rule->forceFill($values)->save();
            $new = array_diff_key($this->consistency->problems($product), $before);

            if ($new !== []) {
                throw OptionRuleRefused::onField('rule_kind', implode(' ', $new));
            }

            return $rule;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function values(Product $product, array $data): array
    {
        $kind = $data['rule_kind'] instanceof OptionRuleKind ? $data['rule_kind']->value : (string) $data['rule_kind'];
        $isTarget = in_array($kind, self::TARGET_KINDS, true);
        $isSize = in_array($kind, self::SIZE_KINDS, true);

        return [
            'product_id' => $product->id, 'rule_kind' => $kind, 'if_option_id' => (int) $data['if_option_id'],
            'then_option_group_id' => $isTarget ? (int) $data['then_option_group_id'] : null,
            'then_option_id' => in_array($kind, self::PINNED_KINDS, true) ? (int) $data['then_option_id'] : null,
            'dimension_axis' => $isSize ? (string) $data['dimension_axis'] : null,
            'dimension_value_mm' => $isSize ? (int) $data['dimension_value_mm'] : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function assertTargetGroup(array $values): void
    {
        if ($values['then_option_id'] !== null && (int) Option::query()->whereKey($values['then_option_id'])->value('option_group_id') !== $values['then_option_group_id']) {
            throw OptionRuleRefused::onField('then_option_id', (string) __('admin.catalog.rules.wrong_group'));
        }
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function assertNotRepeated(OptionRule $rule, array $values): void
    {
        $repeated = $this->others($rule, $values['product_id'])->where('rule_kind', $values['rule_kind'])->where('if_option_id', $values['if_option_id'])
            ->where('then_option_id', $values['then_option_id'])->where('then_option_group_id', $values['then_option_group_id'])->where('dimension_axis', $values['dimension_axis'])->exists();

        if ($repeated) {
            throw OptionRuleRefused::onField('rule_kind', (string) __('admin.catalog.rules.duplicate'));
        }
    }

    /**
     * "A requires B" and "A excludes B" (in either direction) can never both hold, so the second one is refused.
     *
     * @param  array<string, mixed>  $values
     */
    private function assertNoContradiction(OptionRule $rule, array $values): void
    {
        if (! $values['is_active'] || ! in_array($values['rule_kind'], self::PINNED_KINDS, true)) {
            return;
        }

        $opposite = $values['rule_kind'] === OptionRuleKind::Requires->value ? OptionRuleKind::Excludes->value : OptionRuleKind::Requires->value;
        $contradicts = $this->others($rule, $values['product_id'])->where('is_active', true)->where('rule_kind', $opposite)
            ->where(static fn (Builder $query): Builder => $query
                ->where(static fn (Builder $same): Builder => $same->where('if_option_id', $values['if_option_id'])->where('then_option_id', $values['then_option_id']))
                ->orWhere(static fn (Builder $mirrored): Builder => $mirrored->where('if_option_id', $values['then_option_id'])->where('then_option_id', $values['if_option_id'])))
            ->exists();

        if ($contradicts) {
            throw OptionRuleRefused::onField('then_option_id', (string) __('option_rule_checks.contradiction'));
        }
    }

    /**
     * Rules of this product and the shared ones, without the rule being written.
     *
     * @return Builder<OptionRule>
     */
    private function others(OptionRule $rule, int $productId): Builder
    {
        return OptionRule::query()
            ->where(static fn (Builder $query): Builder => $query->whereNull('product_id')->orWhere('product_id', $productId))
            ->when($rule->exists, static fn (Builder $query): Builder => $query->whereKeyNot($rule->getKey()));
    }
}
