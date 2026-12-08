<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Services\Audit\SettingsAuditScope;
use App\Settings\SecuritySettings;
use InvalidArgumentException;

/**
 * The one writer of the admin path setting from the console (SET-13): saves a validated path; the route table follows from the save event. Also produces the unguessable path a live install switches to (DPL, ADM-05).
 */
final readonly class AdminPathChanger
{
    private const string ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    private const int RANDOM_PATH_LENGTH = 24;

    public function __construct(private AdminPath $adminPath, private AdminPathValidator $validator, private SettingsAuditScope $audit) {}

    public function change(string $path): void
    {
        if (! $this->validator->isValid($path)) {
            throw new InvalidArgumentException('The admin path is not valid.');
        }

        $security = app(SecuritySettings::class);
        $security->admin_path = $path;
        $security->save();
    }

    public function resetToDefault(): string
    {
        $this->audit->asRecovery(fn () => $this->change($this->adminPath->default()));

        return $this->adminPath->default();
    }

    /**
     * Switches to a fresh random path and returns it; the caller shows it exactly once.
     */
    public function randomize(): string
    {
        do {
            $path = $this->randomPath();
        } while (! $this->validator->isValid($path));

        $this->change($path);

        return $path;
    }

    public function isDefault(): bool
    {
        return $this->adminPath->current() === $this->adminPath->default();
    }

    private function randomPath(): string
    {
        $lastIndex = strlen(self::ALPHABET) - 1;
        $path = '';

        for ($position = 0; $position < self::RANDOM_PATH_LENGTH; $position++) {
            $path .= self::ALPHABET[random_int(0, $lastIndex)];
        }

        return $path;
    }
}
