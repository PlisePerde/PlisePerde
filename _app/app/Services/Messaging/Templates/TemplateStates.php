<?php

declare(strict_types=1);

namespace App\Services\Messaging\Templates;

use App\Models\NotificationTemplateState;
use App\Services\Messaging\NotificationTemplates;
use InvalidArgumentException;

/**
 * The on/off switch of each e-mail template (CK-028). A template the law or the order needs can never be switched off
 * ({@see NotificationTemplates::isSwitchable()}); a template without a row is on, except the optional notices that start off.
 */
final readonly class TemplateStates
{
    public function __construct(private NotificationTemplates $templates) {}

    public function isEnabled(string $key): bool
    {
        if (! $this->templates->isSwitchable($key)) {
            return true;
        }

        $stored = NotificationTemplateState::query()->where('template_key', $key)->value('is_enabled');

        return $stored === null ? $this->templates->enabledByDefault($key) : (bool) $stored;
    }

    /**
     * @throws InvalidArgumentException when the template must always be sent
     */
    public function set(string $key, bool $enabled): void
    {
        if (! $this->templates->isSwitchable($key)) {
            throw new InvalidArgumentException('Template '.$key.' cannot be switched off.');
        }

        NotificationTemplateState::query()->updateOrCreate(['template_key' => $key], ['is_enabled' => $enabled]);
    }
}
