<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

/**
 * Honeypot and minimum fill time of a public storefront form (SEC-14). The view places `<x-store.honeypot model="website" />`
 * inside the form. A filled trap is answered like a success, so a bot learns nothing; a too fast submission is told to wait.
 */
trait GuardsAgainstBots
{
    use StampsForm;

    public string $website = '';

    protected function botTrapped(): bool
    {
        return $this->website !== '';
    }
}
