<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Services\Security\NetworkAddress;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Single entry point for audit records (ADM-14, ROL-09): who, what, old and new value, IP and a shortened user agent.
 * Secret values are never written (AYR-07): callers pass the marker, key names that look sensitive are redacted and secrets inside text values are scrubbed.
 */
final readonly class AuditLogger
{
    public const string CHANGED = 'changed';

    private const int USER_AGENT_LENGTH = 120;

    private const string SENSITIVE_KEYS = '/password|secret|token|api_key|credential|recovery|otp(?!_(?:ttl|max|send))|iban(?!_last)|card_?number|^card$|^pan$|cvv|cvc/i';

    public function __construct(private Request $request) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $log,
        string $event,
        string $description,
        array $properties = [],
        ?Model $subject = null,
        ?Authenticatable $causer = null,
    ): void {
        $activity = activity($log)
            ->event($event)
            ->withProperties([
                ...$this->redact($properties),
                'ip' => $this->networkOf($this->request->ip()),
                'user_agent' => mb_substr((string) $this->request->userAgent(), 0, self::USER_AGENT_LENGTH),
            ]);

        if ($subject instanceof Model) {
            $activity->performedOn($subject);
        }

        $causer ??= $this->request->user();

        if ($causer instanceof Model) {
            $activity->causedBy($causer);
        }

        $activity->log($description);
    }

    private function networkOf(?string $address): ?string
    {
        return $address === null ? null : NetworkAddress::anonymise($address);
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redact(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEYS, $key) === 1) {
                $values[$key] = self::CHANGED;
            } elseif (is_array($value)) {
                $values[$key] = $this->redact($value);
            } elseif (is_string($value)) {
                $values[$key] = ValueSecrets::scrub($value);
            }
        }

        return $values;
    }
}
