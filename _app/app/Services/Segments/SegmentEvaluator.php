<?php

declare(strict_types=1);

namespace App\Services\Segments;

use App\Enums\OrderStatus;
use App\Services\Regions\BaseCurrency;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Decides whether a customer belongs to a segment, from the segment's rules and the customer's live data: the only place that
 * does (KMP-18). Orders that count are the ones that were really placed (not cancelled, not waiting for payment). A segment with
 * no rules, or one switched off, matches nobody; `all` needs every rule, `any` needs one.
 */
final readonly class SegmentEvaluator
{
    public function __construct(private BaseCurrency $baseCurrency, private BuyerKeys $buyerKeys) {}

    /**
     * A member is measured on the account; a guest (no user) can only meet "first purchase" rules, answered from the keys of the
     * contact the order is placed with (KMP-19). The same keys also catch a member who bought before as a guest.
     *
     * @param  list<string>  $buyerKeys
     */
    public function matches(int $segmentId, ?int $userId, array $buyerKeys = []): bool
    {
        $rules = $this->rulesOf($segmentId);

        return $rules !== null && $this->matchesRules($rules['mode'], $rules['rules'], $userId, $buyerKeys);
    }

    /**
     * The segment's switch, match mode and rules read once, so a bulk rebuild asks the database for them one time instead of
     * once per customer; null when the segment is missing, switched off or has no rules (it matches nobody).
     *
     * @return array{mode: string, rules: Collection<int, stdClass>}|null
     */
    public function rulesOf(int $segmentId): ?array
    {
        $segment = DB::table('segments')->where('id', $segmentId)->first(['match_mode', 'is_active']);

        if ($segment === null || ! (bool) $segment->is_active) {
            return null;
        }

        $rules = DB::table('segment_rules')->where('segment_id', $segmentId)->get();

        return $rules->isEmpty() ? null : ['mode' => (string) $segment->match_mode, 'rules' => $rules];
    }

    /**
     * @param  Collection<int, stdClass>  $rules
     * @param  list<string>  $buyerKeys
     */
    public function matchesRules(string $mode, Collection $rules, ?int $userId, array $buyerKeys = []): bool
    {
        $passed = fn (stdClass $rule): bool => $userId === null ? $this->guestPasses($rule, $buyerKeys) : $this->passes($rule, $userId, $buyerKeys);

        return $mode === 'any' ? $rules->contains($passed) : $rules->every($passed);
    }

    /**
     * Without a contact nobody can tell whether a guest bought before, so the rule is not met (it fails closed).
     *
     * @param  list<string>  $buyerKeys
     */
    private function guestPasses(stdClass $rule, array $buyerKeys): bool
    {
        if ($rule->metric !== 'first_order' || $buyerKeys === []) {
            return false;
        }

        return $this->compare($this->buyerKeys->havePurchased($buyerKeys, OrderStatus::soldValues()) ? 0 : 1, $rule);
    }

    /**
     * @param  list<string>  $buyerKeys
     */
    private function passes(stdClass $rule, int $userId, array $buyerKeys): bool
    {
        $measured = match ($rule->metric) {
            'first_order' => $this->orders($userId)->exists() || $this->buyerKeys->havePurchased($buyerKeys, OrderStatus::soldValues()) ? 0 : 1,
            'order_count' => $this->windowed($this->orders($userId), $rule)->count(),
            'total_spent_minor' => (int) $this->windowed($this->orders($userId), $rule)->where('currency_code', $rule->currency_code ?? $this->baseCurrency->code())->sum('total_minor'),
            'last_order_days_ago' => $this->daysSinceLastOrder($userId),
            'customer_group' => (int) DB::table('users')->where('id', $userId)->value('customer_group_id'),
            'has_consent' => $this->hasConsent($userId) ? 1 : 0,
            default => null,
        };

        return $measured !== null && $this->compare($measured, $rule);
    }

    public function compare(int $measured, stdClass $rule): bool
    {
        $expected = (int) $rule->value_integer;

        return match ($rule->operator) {
            'eq' => $measured === $expected,
            'gte' => $measured >= $expected,
            'lte' => $measured <= $expected,
            default => false,
        };
    }

    private function orders(int $userId): Builder
    {
        return DB::table('orders')->where('user_id', $userId)->whereIn('status', OrderStatus::soldValues());
    }

    private function windowed(Builder $orders, stdClass $rule): Builder
    {
        return $rule->window_days === null ? $orders : $orders->where('placed_at', '>=', now()->subDays((int) $rule->window_days));
    }

    private function daysSinceLastOrder(int $userId): ?int
    {
        $last = $this->orders($userId)->max('placed_at');

        return $last === null ? null : (int) now()->diffInDays((string) $last, true);
    }

    private function hasConsent(int $userId): bool
    {
        return DB::table('consents')->where('user_id', $userId)->where('channel', 'email')->where('purpose', 'marketing')->orderByDesc('occurred_at')->orderByDesc('id')->value('action') === 'granted';
    }
}
