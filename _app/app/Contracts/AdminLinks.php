<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\ProductionJob;
use App\Models\User;

/**
 * Addresses of the admin screens a service points staff at, implemented by the panel (the panel path comes from the settings).
 */
interface AdminLinks
{
    public function marginReport(): string;

    public function purchaseSuggestions(): string;

    public function appointment(string $publicId): string;

    public function returnRequest(string $publicId): string;

    public function serviceRequest(string $publicId): string;

    public function contactMessage(string $publicId): string;

    public function productionJob(ProductionJob $job): string;

    /**
     * Whether the person may open the panel and see this production job.
     */
    public function mayOpenProductionJob(User $user, ProductionJob $job): bool;

    public function stockAlerts(): string;

    public function orders(): string;

    public function returnRequests(): string;

    public function dealerApplications(): string;

    public function bankTransfers(): string;

    /**
     * The moderation list of store reviews or of product reviews.
     */
    public function reviews(bool $store): string;

    /**
     * Whether the person may open the panel and list the reviews the alert would link to.
     */
    public function mayListReviews(User $user, bool $store): bool;
}
