<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Security\TurnstileVerifier;

/**
 * Turnstile check of a public Livewire form (SEC-14); the trap field and the fill time are `GuardsAgainstBots`. The
 * widget (`<x-store.turnstile />`) fills `$turnstileToken` and shows a failure; the form calls `humanCheckFailed()`
 * before it does any work. A token is single-use, so the widget is asked to issue a new one.
 */
trait ChecksHumanToken
{
    public string $turnstileToken = '';

    protected function humanCheckFailed(): bool
    {
        $verifier = app(TurnstileVerifier::class);

        if (! $verifier->enabled()) {
            return false;
        }

        $passed = $verifier->passes($this->turnstileToken, request()->ip());
        $this->turnstileToken = '';
        $this->dispatch('turnstile-reset');

        if (! $passed) {
            $this->addError('turnstileToken', (string) __('bot_check.failed'));
        }

        return ! $passed;
    }
}
