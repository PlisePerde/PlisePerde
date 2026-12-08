<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Merchant\FeedDefinition;
use App\Data\Merchant\FeedResult;

/**
 * Where a built feed goes (GMC-21): a file Merchant Center fetches on a schedule (stage 1) or, later, the Merchant API.
 */
interface MerchantFeedDriver
{
    public function publish(FeedDefinition $feed, FeedResult $result): void;
}
