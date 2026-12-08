<?php

declare(strict_types=1);

namespace App\Services\Segments;

use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Rebuilds the member list of a segment from its rules (the list is only a fast copy; the evaluator decides orders, KMP-18).
 * The old list is replaced in one transaction, so a reader never sees half a list.
 */
final readonly class SegmentComputer
{
    private const int CHUNK = 500;

    public function __construct(private SegmentEvaluator $evaluator, private SegmentBulkMeasurer $measurer) {}

    /**
     * @return int how many customers are in the segment now
     */
    public function compute(int $segmentId): int
    {
        $rules = $this->evaluator->rulesOf($segmentId);
        $members = $rules === null ? [] : $this->matching($rules['mode'], $rules['rules']);

        DB::transaction(function () use ($segmentId, $members): void {
            DB::table('segment_members')->where('segment_id', $segmentId)->delete();

            foreach (array_chunk($members, self::CHUNK) as $chunk) {
                DB::table('segment_members')->insert(array_map(static fn (int $userId): array => ['segment_id' => $segmentId, 'user_id' => $userId, 'computed_at' => now()], $chunk));
            }

            DB::table('segments')->where('id', $segmentId)->update(['last_computed_at' => now(), 'updated_at' => now()]);
        });

        return count($members);
    }

    /**
     * How many customers rules that are not saved yet would match, through the same measuring.
     *
     * @param  list<array<string, mixed>>  $rules  metric, operator, value_integer, window_days, currency_code
     */
    public function estimate(string $mode, array $rules): int
    {
        return $rules === [] ? 0 : count($this->matching($mode, collect($rules)->map(static fn (array $rule): stdClass => (object) $rule)->values()));
    }

    /**
     * Every customer of the segment from one grouped query per rule: each rule yields the set of customers that meet it, `all` intersects
     * the sets and `any` joins them. The numbers come from {@see SegmentBulkMeasurer}, the comparison from the evaluator.
     *
     * @param  Collection<int, stdClass>  $rules
     * @return list<int>
     */
    private function matching(string $mode, Collection $rules): array
    {
        $customers = array_map(intval(...), $this->customers()->orderBy('users.id')->pluck('users.id')->all());
        $sets = [];

        foreach ($rules as $rule) {
            $measured = $this->measurer->measure($rule);
            $default = $this->measurer->defaultFor($rule);
            $met = [];

            foreach ($customers as $userId) {
                $value = $measured[$userId] ?? $default;

                if ($measured !== null && $value !== null && $this->evaluator->compare($value, $rule)) {
                    $met[$userId] = true;
                }
            }

            $sets[] = $met;
        }

        $members = [];

        foreach ($customers as $userId) {
            $hits = array_filter($sets, static fn (array $met): bool => isset($met[$userId]));

            if ($mode === 'any' ? $hits !== [] : count($hits) === count($sets)) {
                $members[] = $userId;
            }
        }

        return $members;
    }

    /**
     * Customers only: an account holding a staff role is not measured as a customer.
     */
    private function customers(): Builder
    {
        return DB::table('users')->select('users.id')->whereNotExists(static function (Builder $staff): void {
            $staff->select(DB::raw('1'))->from('model_has_roles')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', (new User)->getMorphClass())
                ->whereIn('model_has_roles.role_id', DB::table('roles')->whereIn('name', StaffRole::names())->select('id'));
        });
    }

    /**
     * @return int how many active segments were rebuilt
     */
    public function computeAll(): int
    {
        $ids = DB::table('segments')->where('is_active', true)->pluck('id');

        foreach ($ids as $id) {
            $this->compute((int) $id);
        }

        return $ids->count();
    }
}
