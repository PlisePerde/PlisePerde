<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceRequests;

use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * What on the service request list waits for staff: new requests, and open ones whose latest message came from the customer.
 */
final class ServiceRequestQueues
{
    public const string AWAITING_REPLY = 'awaiting_reply';

    public const string ATTENTION = 'attention';

    public const string OPEN = 'open';

    private const string MESSAGE = 'service_request.message';

    private const array ENDED = ['resolved', 'declined', 'closed'];

    /**
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    public static function awaitingReply(Builder $query): Builder
    {
        $query->getQuery()->whereNotIn('status', self::ENDED)->whereExists(static function (QueryBuilder $message): void {
            $message->selectRaw('1')->from('activity_log as m')->where('m.subject_type', 'service_request')->whereColumn('m.subject_id', 'service_requests.id')
                ->where('m.description', self::MESSAGE)->where('m.properties->from', 'customer')
                // No later message at all: the customer had the last word.
                ->whereNotExists(static function (QueryBuilder $later): void {
                    $later->selectRaw('1')->from('activity_log as n')->where('n.subject_type', 'service_request')->whereColumn('n.subject_id', 'm.subject_id')
                        ->where('n.description', self::MESSAGE)->whereColumn('n.id', '>', 'm.id');
                });
        });

        return $query;
    }

    /**
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    public static function attention(Builder $query): Builder
    {
        return $query->where(static fn (Builder $either): Builder => $either->whereIn('status', [ServiceRequestStatus::Submitted->value])
            ->orWhere(static fn (Builder $waiting): Builder => self::awaitingReply($waiting)));
    }

    /**
     * @param  Builder<ServiceRequest>  $query
     * @return Builder<ServiceRequest>
     */
    public static function open(Builder $query): Builder
    {
        $query->getQuery()->whereNotIn('status', self::ENDED);

        return $query;
    }

    /**
     * An open request older than the target is late.
     */
    public static function isLate(ServiceRequest $record): bool
    {
        $created = $record->getAttribute('created_at');

        return $created !== null && ! in_array($record->status, self::ENDED, true) && now()->subDays(config()->integer('panel_limits.service.target_days'))->greaterThan($created);
    }

    /**
     * Who sent the latest message of the request in the outer query.
     */
    public static function latestSender(): QueryBuilder
    {
        return DB::table('activity_log as m')->select('m.properties->from')->where('m.subject_type', 'service_request')->whereColumn('m.subject_id', 'service_requests.id')
            ->where('m.description', self::MESSAGE)->orderByDesc('m.id')->limit(1);
    }
}
