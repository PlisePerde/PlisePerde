<?php

declare(strict_types=1);

namespace App\Data\Merchant;

use Closure;
use JsonSerializable;
use SensitiveParameter;

/**
 * The Merchant Center account, the API data source and the service account that may write to it, read from the encrypted
 * `integrations.merchant_api_credentials` setting. The private key never leaves this object (it is hidden from traces and dumps).
 */
final readonly class MerchantApiAccount implements JsonSerializable
{
    /** The key sits inside a closure: `var_export()` prints no value for one and `serialize()` refuses it, so neither can leak it. */
    private Closure $reveal;

    public function __construct(
        public string $accountId,
        public string $dataSourceId,
        public string $clientEmail,
        #[SensitiveParameter] string $privateKey,
    ) {
        $this->reveal = static fn (): string => $privateKey;
    }

    /**
     * @param  array<int|string, mixed>  $credentials  keys: account_id, data_source_id, client_email, private_key
     */
    public static function fromCredentials(array $credentials): ?self
    {
        $values = [];

        foreach (['account_id', 'data_source_id', 'client_email', 'private_key'] as $key) {
            $value = $credentials[$key] ?? null;

            if (! is_string($value) && ! is_int($value)) {
                return null;
            }

            $values[$key] = trim((string) $value);

            if ($values[$key] === '') {
                return null;
            }
        }

        return new self($values['account_id'], $values['data_source_id'], $values['client_email'], str_replace('\n', "\n", $values['private_key']));
    }

    public function privateKey(): string
    {
        return ($this->reveal)();
    }

    public function dataSourceName(): string
    {
        return 'accounts/'.$this->accountId.'/dataSources/'.$this->dataSourceId;
    }

    public function parent(): string
    {
        return 'accounts/'.$this->accountId;
    }

    /**
     * A JSON encoding (a log context, an API answer) carries the account but never the key.
     *
     * @return array<string, string>
     */
    public function jsonSerialize(): array
    {
        return $this->__debugInfo();
    }

    /**
     * Credentials never show up in a dump or a log line.
     *
     * @return array<string, string>
     */
    public function __debugInfo(): array
    {
        return ['accountId' => $this->accountId, 'dataSourceId' => $this->dataSourceId, 'clientEmail' => $this->clientEmail];
    }
}
