<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Services\Security\FormGuard;
use Livewire\Attributes\Locked;

/**
 * Minimum fill time of a public Livewire form (SEC-14): the form is stamped when it is mounted, and the submit method calls
 * `submittedTooFast()` before it does any work. The message appears next to the form (`<x-store.honeypot>` or the panel page).
 */
trait StampsForm
{
    #[Locked]
    public string $formStamp = '';

    public function mountStampsForm(): void
    {
        $this->formStamp = app(FormGuard::class)->stamp(self::class);
    }

    protected function submittedTooFast(): bool
    {
        if (! app(FormGuard::class)->isTooFast($this->formStamp, self::class)) {
            return false;
        }

        $this->addError('formStamp', (string) __('bot_check.too_fast'));

        return true;
    }
}
