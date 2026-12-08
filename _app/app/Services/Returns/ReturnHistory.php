<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnStatus;
use App\Enums\ReturnTransitionReason;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The history of a return in `activity_log` (Q-118): every step with time, actor, reason code and note (IAD-23).
 */
final readonly class ReturnHistory
{
    private const string LOG = 'return';

    private const string STATUS_CHANGED = 'return.status_changed';

    public function record(int $returnId, ?ReturnStatus $from, ReturnStatus $to, ReturnTransitionReason $reason, ?int $actorId, ?string $note): void
    {
        DB::table('activity_log')->insert([
            'public_id' => Str::upper((string) Str::ulid()), 'log_name' => self::LOG, 'description' => self::STATUS_CHANGED, 'subject_type' => self::LOG, 'subject_id' => $returnId,
            'causer_type' => $actorId === null ? null : User::class, 'causer_id' => $actorId,
            'properties' => json_encode(['from' => $from?->value, 'to' => $to->value, 'reason' => $reason->value, 'note' => $note], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * @return list<array{at: CarbonImmutable, from: string|null, to: string, reason: string, note: string|null, actor_id: int|null}> oldest first
     */
    public function of(int $returnId): array
    {
        $steps = [];

        foreach (DB::table('activity_log')->where('log_name', self::LOG)->where('subject_type', self::LOG)->where('subject_id', $returnId)->where('description', self::STATUS_CHANGED)->orderBy('id')->get(['created_at', 'properties', 'causer_id']) as $row) {
            $properties = (array) json_decode((string) $row->properties, true);
            $steps[] = [
                'at' => CarbonImmutable::parse((string) $row->created_at, 'UTC'),
                'from' => isset($properties['from']) ? (string) $properties['from'] : null,
                'to' => (string) ($properties['to'] ?? ''),
                'reason' => (string) ($properties['reason'] ?? ''),
                'note' => isset($properties['note']) ? (string) $properties['note'] : null,
                'actor_id' => $row->causer_id === null ? null : (int) $row->causer_id,
            ];
        }

        return $steps;
    }

    /**
     * The moment the request last reached a status, or null.
     */
    public function reachedAt(int $returnId, ReturnStatus $status): ?CarbonImmutable
    {
        $reached = array_values(array_filter($this->of($returnId), static fn (array $step): bool => $step['to'] === $status->value));

        return $reached === [] ? null : $reached[count($reached) - 1]['at'];
    }

    /**
     * The latest note staff wrote with a rejection or an information request, the one the customer is shown (IAD-24).
     */
    public function customerNote(int $returnId): ?string
    {
        foreach (array_reverse($this->of($returnId)) as $step) {
            if (in_array($step['to'], [ReturnStatus::Rejected->value, ReturnStatus::InfoRequested->value], true) && $step['note'] !== null) {
                return $step['note'];
            }
        }

        return null;
    }

    /**
     * Whether staff resolved the request without a pick-up (IAD-26): the status is `received` for the state machine, but no parcel
     * ever came back (TD-187).
     */
    public function resolvedWithoutPickup(int $returnId): bool
    {
        return $this->resolvedWithoutPickupQuery()->where('subject_id', $returnId)->exists();
    }

    /**
     * Sub-select for list queries: 1 when the request was resolved without a pick-up, so a list never asks per row.
     */
    public function resolvedWithoutPickupSubSelect(): Builder
    {
        return $this->resolvedWithoutPickupQuery()->selectRaw('count(*) > 0')->whereColumn('subject_id', 'returns.id');
    }

    private function resolvedWithoutPickupQuery(): Builder
    {
        return DB::table('activity_log')->where('log_name', self::LOG)->where('subject_type', self::LOG)->where('description', self::STATUS_CHANGED)
            ->where('properties->reason', ReturnTransitionReason::ResolvedWithoutPickup->value);
    }
}
