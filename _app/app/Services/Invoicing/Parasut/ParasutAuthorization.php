<?php

declare(strict_types=1);

namespace App\Services\Invoicing\Parasut;

use App\Exceptions\Invoicing\InvoiceException;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/**
 * The one step of the Paraşüt connection a person must take: OAuth 2.0 Authorization Code with PKCE
 * (devhub.parasut.com/oauth-rehberi). The authorization address is always built here, `state` guards the return, and the
 * code verifier never leaves the session. `offline_access` is asked for so the refresh token outlives the user's session.
 */
final readonly class ParasutAuthorization
{
    private const string SESSION_KEY = 'parasut_authorization';

    private const int VERIFIER_LENGTH = 64;

    private const int STATE_LENGTH = 40;

    public function __construct(private ParasutAccount $account, private ParasutTokens $tokens, private Session $session) {}

    /**
     * @return string the address to send the staff member to
     */
    public function start(string $redirectUri): string
    {
        $verifier = Str::random(self::VERIFIER_LENGTH);
        $state = Str::random(self::STATE_LENGTH);
        $this->session->put(self::SESSION_KEY, ['state' => $state, 'verifier' => $verifier, 'redirect_uri' => $redirectUri]);

        return $this->account->authorizeUrl().'?'.http_build_query(array_filter([
            'client_id' => (string) $this->account->value('client_id'),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => config()->string('invoicing.parasut.scope'),
            'state' => $state,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'kc_idp_hint' => config('invoicing.parasut.identity_provider_hint'),
        ]), '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Finishes the return from Paraşüt: the state must be the one this session started with, then the code becomes tokens.
     */
    public function complete(string $code, string $state): void
    {
        $pending = $this->session->pull(self::SESSION_KEY);

        if (! is_array($pending) || ! is_string($pending['state'] ?? null) || ! hash_equals($pending['state'], $state)) {
            throw InvoiceException::integrator('The Paraşüt authorization did not start in this session.');
        }

        $this->tokens->exchange($code, (string) $pending['verifier'], (string) $pending['redirect_uri']);
    }
}
