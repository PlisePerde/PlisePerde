<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * The language file groups whose texts staff may replace: the storefront groups (ADR-0334) and the e-mail groups (ADR 0690),
 * minus the keys that carry a legal meaning or a security purpose.
 */
final readonly class TextGroups
{
    /**
     * @return list<string>
     */
    public function all(): array
    {
        return array_values(array_unique([...config()->array('text_overrides.groups'), ...config()->array('text_overrides.mail_groups')]));
    }

    public function covers(string $group): bool
    {
        return in_array($group, $this->all(), true);
    }

    public function isProtected(string $key): bool
    {
        foreach (config()->array('text_overrides.protected_keys') as $rule) {
            if (is_string($rule) && ($key === $rule || (str_ends_with($rule, '.') && str_starts_with($key, $rule)))) {
                return true;
            }
        }

        return false;
    }
}
