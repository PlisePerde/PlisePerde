<?php

declare(strict_types=1);

namespace App\Services\Messaging;

/**
 * Checks an HMAC-SHA256 webhook signature against the current secret and, during a key rotation, the previous one
 * (ARC-01-0339/0343): the sender keeps signing with the old key for a while after the new one is saved, and a delivery
 * signed with it must not be dropped. Both keys are always compared, so the answer does not reveal which one matched.
 */
final class WebhookSignature
{
    public static function accepts(string $rawBody, string $signature, ?string $current, ?string $previous, string $prefix = ''): bool
    {
        $accepted = false;

        foreach ([$current, $previous] as $secret) {
            if ($secret === null || $secret === '') {
                continue;
            }

            $accepted = hash_equals($prefix.hash_hmac('sha256', $rawBody, $secret), $signature) || $accepted;
        }

        return $accepted;
    }
}
