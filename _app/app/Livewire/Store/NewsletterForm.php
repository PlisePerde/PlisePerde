<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Newsletter\Newsletter;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * The newsletter box (T-2.13.02, IYS-06, IYS-08): only an e-mail address and an unticked permission box. Submitting sends a
 * confirmation link; the permission is recorded when the link is confirmed. The answer is the same whether or not the address is
 * already subscribed, so the form cannot be used to find out who subscribed. Shown only while a permission text is published.
 */
final class NewsletterForm extends Component
{
    use ChecksHumanToken;
    use GuardsAgainstBots;

    public string $email = '';

    public bool $agreed = false;

    public bool $sent = false;

    public ?string $failure = null;

    public function submit(): void
    {
        $this->failure = null;
        $this->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'agreed' => ['accepted'],
        ]);

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'newsletter:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('newsletter.form.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        app(Newsletter::class)->request($this->email, app()->getLocale());

        $this->reset('email', 'agreed');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.store.newsletter-form', ['open' => app(Newsletter::class)->isOpen(app()->getLocale())]);
    }
}
