<?php

declare(strict_types=1);

namespace App\Services\Settings;

/**
 * Lists settings that are still null after installation: features bound to them count as disabled
 * (settings-reference.md Sınır Durumları, Q-39).
 */
final readonly class UnsetSettingsFinder
{
    public function __construct(private SettingsCatalog $catalog) {}

    /**
     * @return list<string> keys such as "payments.iyzico_api_key"
     */
    public function find(): array
    {
        $unset = [];

        foreach ($this->catalog->classesByGroup() as $group => $class) {
            foreach (app($class)->toArray() as $name => $value) {
                if ($value === null) {
                    $unset[] = $group.'.'.$name;
                }
            }
        }

        return $unset;
    }
}
