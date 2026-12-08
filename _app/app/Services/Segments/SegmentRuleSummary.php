<?php

declare(strict_types=1);

namespace App\Services\Segments;

use App\Enums\SegmentMetric;
use App\Models\Segment;
use App\Models\SegmentRule;
use App\Services\Localization\MinorUnits;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * The stored rules of a segment in one readable line (BJ-04).
 */
final readonly class SegmentRuleSummary
{
    public function __construct(private BaseCurrency $baseCurrency) {}

    public function of(Segment $segment): string
    {
        // The rules come loaded with the list, so a page of segments costs one query for all of them.
        $parts = $segment->rules->sortBy('id')->map(function (SegmentRule $rule): string {
            $metric = SegmentMetric::tryFrom((string) $rule->getRawOriginal('metric'));
            $value = (string) $rule->value_integer;

            if ($metric === SegmentMetric::TotalSpentMinor) {
                $value = MinorUnits::withCurrency((int) $rule->value_integer, (string) ($rule->currency_code ?? $this->baseCurrency->code()));
            } elseif ($metric === SegmentMetric::CustomerGroup) {
                $value = (string) (DB::table('customer_groups')->where('id', (int) $rule->value_integer)->value('name') ?? $value);
            }

            $line = __('segments.metrics.'.$rule->getRawOriginal('metric'), ['currency' => (string) ($rule->currency_code ?? $this->baseCurrency->code())]).' '.__('segments.operators.'.$rule->getRawOriginal('operator')).' '.$value;

            return $rule->window_days === null ? $line : $line.' '.__('order_ops.segment.within', ['days' => (int) $rule->window_days]);
        })->all();

        return implode(' '.__('order_ops.segment.joined.'.($segment->getRawOriginal('match_mode') === 'any' ? 'any' : 'all')).' ', $parts);
    }
}
