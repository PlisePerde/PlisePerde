<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Newsletter\RequestNewsletterSignup;
use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Newsletter\Newsletter;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * The footer newsletter strip with JavaScript (T-2.13.02, IYS-06, IYS-08): only an e-mail address. Submitting sends a
 * confirmation link; the permission is recorded when the link is confirmed. The answer is the same whether or not the address is
 * already subscribed, so the form cannot be used to find out who subscribed. Shown only while a permission text is published.
 */
final class NewsletterForm extends Component
{
    use ChecksHumanToken;
    use GuardsAgainstBots;

    public string $email = '';

    public bool $sent = false;

    public ?string $failure = null;

    public function submit(RequestNewsletterSignup $signup): void
    {
        $this->failure = null;
        $this->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
        ]);

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $this->failure = $signup->handle($this->email, app()->getLocale(), request()->ip());

        if ($this->failure === null) {
            $this->reset('email');
            $this->sent = true;
        }
    }

    /**
     * Until the component loads, the page shows the same strip as a plain form, so it works and reads the same without JavaScript.
     */
    public function placeholder(): View
    {
        return view('livewire.store.newsletter-form-placeholder');
    }

    public function render(): View
    {
        return view('livewire.store.newsletter-form', ['open' => app(Newsletter::class)->isOpen(app()->getLocale())]);
    }
}
