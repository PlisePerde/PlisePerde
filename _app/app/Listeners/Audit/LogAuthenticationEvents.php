<?php

declare(strict_types=1);

namespace App\Listeners\Audit;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Identity\IdentifierDigest;
use App\Services\Identity\SignInContext;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Sign-in, sign-out, failed sign-in and lockout records (T-1B.7.05, MUS-28): time, network, user agent, the kind of identifier typed,
 * a keyed hash of its normalized form and the result. The identifier itself and the password are never written (MUS-29); failed
 * attempts feed the burst metric M26.
 */
final readonly class LogAuthenticationEvents
{
    public function __construct(private AuditLogger $audit, private IdentifierDigest $digest, private SignInContext $context) {}

    public function handleLogin(Login $event): void
    {
        $user = $event->user;

        if ($user instanceof User) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
        }

        $this->record('login', 'success', $this->context->identifier() ?? ($user instanceof User ? (string) $user->email : null), ['guard' => $event->guard], $user instanceof Model ? $user : null, $user);
    }

    public function handleLogout(Logout $event): void
    {
        $user = $event->user;

        $this->record('logout', 'success', $user instanceof User ? (string) $user->email : null, ['guard' => $event->guard], $user instanceof Model ? $user : null, $user);
    }

    public function handleFailed(Failed $event): void
    {
        $typed = $this->context->identifier() ?? (is_string($event->credentials['email'] ?? null) ? $event->credentials['email'] : null);

        $this->record('login_failed', 'failure', $typed, ['guard' => $event->guard]);
    }

    public function handleLockout(Lockout $event): void
    {
        $input = $event->request->input('email');
        $identifier = $this->context->identifier() ?? (is_string($input) ? $input : null);

        // Every refused try inside a lockout fires the event again; one entry per identifier and window says as much (TD-243).
        $window = hash('sha256', $identifier.'|'.$event->request->ip());

        if (! Cache::add('audit:lockout:'.$window, true, config()->integer('security.lockout_audit_seconds'))) {
            return;
        }

        $this->record('lockout', 'throttled', $identifier);
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function record(string $event, string $result, ?string $identifier, array $properties = [], ?Model $subject = null, mixed $causer = null): void
    {
        $typed = $identifier !== null && trim($identifier) !== '';

        $this->audit->record('auth', $event, $event, [
            ...$properties,
            'result' => $result,
            'identifier_type' => $typed ? $this->digest->typeOf($identifier) : null,
            'identifier_hash' => $typed ? $this->digest->of($identifier) : null,
        ], $subject, $causer);
    }
}
