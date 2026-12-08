<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Models\ContactMessage;
use App\Services\Contact\ContactDesk;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Settings\ContactSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The form of the contact page (K-12): a written message answered by e-mail, or a request to be called back. Each part has
 * its own panel switch; the trap field, the fill time, the human check and the shared `forms` limit guard it.
 */
final class ContactForm extends Component
{
    use ChecksHumanToken;
    use ChoosesPhoneCountry;
    use GuardsAgainstBots;

    #[Locked]
    public string $locale = '';

    public string $kind = ContactMessage::MESSAGE;

    public string $topic = '';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $preferredTime = '';

    public string $message = '';

    public bool $sent = false;

    public ?string $failure = null;

    public function mount(): void
    {
        $this->locale = app()->getLocale();
        $this->kind = $this->kinds()[0] ?? ContactMessage::MESSAGE;
    }

    public function hydrate(): void
    {
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    public function submit(): void
    {
        $this->failure = null;

        if (! in_array($this->kind, $this->kinds(), true)) {
            return;
        }

        $callback = $this->kind === ContactMessage::CALLBACK;
        $topics = app(ContactDesk::class)->topics($this->locale);
        $this->validate([
            // The rules follow the order of the fields, so the error summary lists them as the form shows them.
            'topic' => $topics === [] ? ['nullable'] : ['required', Rule::in($topics)],
            'name' => ['required', 'string', 'max:150'],
            'email' => $callback ? ['nullable'] : ['required', 'email:rfc', 'max:254'],
            'phone' => $callback ? ['required', 'string', 'max:32'] : ['nullable'],
            'preferredTime' => ['nullable', 'string', 'max:100'],
            'message' => $callback ? ['nullable', 'string', 'max:2000'] : ['required', 'string', 'max:2000'],
        ], attributes: collect(['name' => 'name', 'topic' => 'topic', 'email' => 'email', 'phone' => 'phone', 'preferredTime' => 'preferred_time', 'message' => 'message'])
            ->map(static fn (string $key): string => (string) __('contact_form.attributes.'.$key))->all());

        $phone = $callback ? $this->phoneE164($this->phone) : null;

        if ($callback && $phone === null) {
            $this->addError('phone', (string) __('customer.profile.phone_invalid'));

            return;
        }

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'contact-form:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('contact_form.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        app(ContactDesk::class)->receive([
            'kind' => $this->kind, 'topic' => $this->topic === '' ? null : $this->topic, 'name' => trim($this->name),
            'email' => $callback ? null : trim($this->email), 'phone' => $phone, 'preferred_time' => $callback && trim($this->preferredTime) !== '' ? trim($this->preferredTime) : null,
            'message' => trim($this->message) === '' ? null : trim($this->message), 'locale' => $this->locale,
        ]);

        $this->reset('topic', 'name', 'email', 'phone', 'preferredTime', 'message');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.store.contact-form', ['kinds' => $this->kinds(), 'topics' => app(ContactDesk::class)->topics($this->locale)]);
    }

    /**
     * @return list<string> the parts the shop switched on
     */
    private function kinds(): array
    {
        $settings = app(ContactSettings::class);

        return array_keys(array_filter([ContactMessage::MESSAGE => $settings->form_enabled, ContactMessage::CALLBACK => $settings->callback_enabled]));
    }
}
