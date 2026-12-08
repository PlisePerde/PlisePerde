<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * The recommended protection values of the security settings (config/security.php `recommended`, config/rate-limits.php).
 */
final class RecommendedSecurityValues
{
    /**
     * @param  array<string, mixed>  $current  the form state of the security group
     * @return array<string, mixed> the properties to replace; only limiters the form holds are touched
     */
    public function formState(array $current): array
    {
        /** @var array<string, array{max: int, decay_seconds: int}> $shipped */
        $shipped = config()->array('rate-limits');
        $limits = (array) ($current['rate_limits'] ?? []);

        foreach (array_keys($limits) as $name) {
            if (isset($shipped[$name])) {
                $limits[$name] = $shipped[$name];
            }
        }

        return [...config()->array('security.recommended'), 'rate_limits' => $limits];
    }
}
