<?php

declare(strict_types=1);

namespace App\Data\Payments;

/**
 * A payment form hosted by the provider: shown in an iframe or opened by redirect. The page never touches card numbers.
 */
final readonly class HostedSession
{
    public const string KIND_REDIRECT = 'redirect';

    public const string KIND_IFRAME = 'iframe';

    public function __construct(
        public string $provider,
        public string $token,
        public string $url,
        public string $kind,
    ) {}

    public function isRedirect(): bool
    {
        return $this->kind === self::KIND_REDIRECT;
    }

    /**
     * Only an https address is ever framed or redirected to: a provider answer with another scheme (javascript:, data:, http:) is refused.
     */
    public function hasSecureUrl(): bool
    {
        return preg_match('#^https://#i', $this->url) === 1 && filter_var($this->url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @return array{provider: string, token: string, url: string, kind: string}
     */
    public function toArray(): array
    {
        return ['provider' => $this->provider, 'token' => $this->token, 'url' => $this->url, 'kind' => $this->kind];
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public static function fromArray(array $data): ?self
    {
        if (! isset($data['provider'], $data['token'], $data['url'], $data['kind']) || ! is_string($data['provider']) || ! is_string($data['token']) || ! is_string($data['url']) || ! is_string($data['kind'])) {
            return null;
        }

        return new self($data['provider'], $data['token'], $data['url'], $data['kind']);
    }
}
