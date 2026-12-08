<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Privacy\PrivacyRequests;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * The guest's data request form (KVKK m. 11, AC-LEG-10): no account needed, a hidden field catches bots, the shared `forms`
 * limiter slows floods. The answer is only the same "we sent you a link" text whether or not the address is known, so the form
 * cannot be used to find out who is a customer.
 */
final class PrivacyRequestForm extends Component
{
    use ChecksHumanToken;
    use GuardsAgainstBots;

    public string $email = '';

    public string $kind = '';

    public string $description = '';

    public bool $sent = false;

    public ?string $failure = null;

    public function submit(): void
    {
        $this->failure = null;
        $this->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'kind' => ['required', 'in:'.implode(',', PrivacyRequests::KINDS)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'privacy-request:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('privacy_request.form.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        app(PrivacyRequests::class)->submitGuest($this->email, $this->kind, trim($this->description) === '' ? null : trim($this->description), app()->getLocale());

        $this->reset('email', 'kind', 'description');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.store.privacy-request-form');
    }
}
