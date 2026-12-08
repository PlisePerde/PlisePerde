<?php

declare(strict_types=1);

namespace App\Services\Merchant\Api;

use App\Contracts\MerchantApiClient;
use App\Data\Merchant\MerchantApiAccount;
use App\Exceptions\Merchant\MerchantApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Merchant API products_v1 over HTTPS: `productInputs:insert` replaces a product input in the API data source and
 * `productInputs/{id}` removes one (the id is the unpadded base64url form of `contentLanguage~feedLabel~offerId`, which Google
 * recommends for every product id). Temporary failures (429 and 5xx, dropped connections) are retried with growing waits.
 */
final readonly class HttpMerchantApiClient implements MerchantApiClient
{
    private const array RETRYABLE_STATUSES = [429, 500, 502, 503, 504];

    public function __construct(private GoogleAccessToken $tokens) {}

    public function insert(MerchantApiAccount $account, array $productInput): void
    {
        $url = config()->string('merchant.api.base_url').'/'.$account->parent().'/productInputs:insert';

        $this->send('insert', fn (PendingRequest $request): Response => $request->post($url.'?'.http_build_query(['dataSource' => $account->dataSourceName()]), $productInput), $account);
    }

    public function delete(MerchantApiAccount $account, string $contentLanguage, string $feedLabel, string $offerId): void
    {
        $id = rtrim(strtr(base64_encode($contentLanguage.'~'.$feedLabel.'~'.$offerId), '+/', '-_'), '=');
        $url = config()->string('merchant.api.base_url').'/'.$account->parent().'/productInputs/'.$id;

        $this->send('delete', fn (PendingRequest $request): Response => $request->delete($url.'?'.http_build_query(['dataSource' => $account->dataSourceName()])), $account);
    }

    public function ping(MerchantApiAccount $account): void
    {
        $url = config()->string('merchant.api.base_url').'/'.$account->parent().'/products';

        $this->send('ping', fn (PendingRequest $request): Response => $request->get($url, ['pageSize' => 1]), $account);
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(string $name, callable $call, MerchantApiAccount $account): void
    {
        /** @var list<int> $waits */
        $waits = config('merchant.api.retry_milliseconds');

        $request = Http::withToken($this->tokens->for($account))->acceptJson()->timeout(config()->integer('merchant.api.request_timeout_seconds'))->retry(
            $waits,
            when: static fn (mixed $exception): bool => $exception instanceof ConnectionException || ($exception instanceof RequestException && in_array($exception->response->status(), self::RETRYABLE_STATUSES, true)),
            throw: false,
        );

        try {
            $response = $call($request);
        } catch (ConnectionException) {
            throw MerchantApiException::unreachable($name);
        }

        if ($response->failed()) {
            throw MerchantApiException::rejected($name, $response->status(), (string) ($response->json('error.message') ?? $response->reason()));
        }
    }
}
