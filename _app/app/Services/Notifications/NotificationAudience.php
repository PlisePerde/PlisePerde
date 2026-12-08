<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Both panels keep their messages in the same table, and one person may be a member and a member of staff at once. Only what
 * was written for the person as a customer carries the member mark; the shop and the customer panel read exactly those, and the
 * admin panel reads everything else, so a system alert never reaches the storefront (ADR-0759).
 */
final class NotificationAudience
{
    public const string KEY = 'audience';

    public const string MEMBER = 'member';

    private const string COLUMN = 'data->viewData->'.self::KEY;

    /**
     * @param  Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>  $query
     */
    public static function restrictToMember(Builder|Relation $query): void
    {
        self::base($query)->where(self::COLUMN, self::MEMBER);
    }

    /**
     * @param  Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>  $query
     */
    public static function restrictToStaff(Builder|Relation $query): void
    {
        self::base($query)->where(static fn (QueryBuilder $inner): QueryBuilder => $inner->whereNull(self::COLUMN)->orWhere(self::COLUMN, '!=', self::MEMBER));
    }

    /**
     * The JSON path is not a model property, so the condition is written on the query underneath.
     *
     * @param  Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>  $query
     */
    private static function base(Builder|Relation $query): QueryBuilder
    {
        return ($query instanceof Relation ? $query->getQuery() : $query)->getQuery();
    }
}
