<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Models\ProductionJob;
use App\Services\Routing\SiteUrl;

/**
 * The address printed as a QR code on the workshop sheet (AS-05, ADR 0321). It names no admin path and no job detail: it is a
 * neutral address that only a signed-in staff member with the right to the job is taken further from.
 */
final class WorkshopJobLink
{
    public const string ROUTE = 'workshop.job-link';

    public function jobFor(string $jobPublicId): ?ProductionJob
    {
        return ProductionJob::query()->where('public_id', $jobPublicId)->first();
    }

    public function url(string $jobPublicId): string
    {
        return SiteUrl::to(route(self::ROUTE, ['publicId' => $jobPublicId], false));
    }
}
