<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Merchant\MerchantApiAccount;
use App\Exceptions\Merchant\MerchantApiException;

/**
 * The Merchant API (products_v1) calls the stage 2 driver needs: replace one product input, remove one product input; plus a read-only
 * ping that proves the credentials work.
 */
interface MerchantApiClient
{
    /**
     * @param  array<string, mixed>  $productInput  a `ProductInput` resource (offerId, contentLanguage, feedLabel, productAttributes)
     *
     * @throws MerchantApiException
     */
    public function insert(MerchantApiAccount $account, array $productInput): void;

    /**
     * @throws MerchantApiException
     */
    public function delete(MerchantApiAccount $account, string $contentLanguage, string $feedLabel, string $offerId): void;

    /**
     * Reads one page of products and changes nothing.
     *
     * @throws MerchantApiException
     */
    public function ping(MerchantApiAccount $account): void;
}
