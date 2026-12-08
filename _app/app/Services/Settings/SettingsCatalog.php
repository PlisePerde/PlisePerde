<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Spatie\LaravelSettings\Settings;
use Spatie\LaravelSettings\SettingsContainer;

/**
 * Lists every settings class by group so export and import never hard-code group names.
 */
final readonly class SettingsCatalog
{
    public function __construct(private SettingsContainer $container) {}

    /**
     * @return array<string, class-string<Settings>> group code => settings class
     */
    public function classesByGroup(): array
    {
        $classes = [];

        /** @var class-string<Settings> $class */
        foreach ($this->container->getSettingClasses() as $class) {
            $classes[$class::group()] = $class;
        }

        ksort($classes);

        return $classes;
    }
}
