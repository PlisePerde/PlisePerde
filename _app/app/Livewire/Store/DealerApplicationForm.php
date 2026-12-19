<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Checkout\BillingRules;
use App\Services\Dealers\DealerApplications;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * The dealer application form at /bayi-basvurusu/ (B2B-05, B2B-49): no account needed, a hidden field catches bots, the human
 * check and the shared `forms` limiter slow floods. Staff decide in the panel; nothing here grants a price.
 */
final class DealerApplicationForm extends Component
{
    use ChecksHumanToken;
    use ChoosesPhoneCountry;
    use GuardsAgainstBots;

    public string $company = '';

    public string $contact = '';

    public string $email = '';

    public string $phone = '';

    public string $taxNumber = '';

    public string $city = '';

    public string $message = '';

    public bool $sent = false;

    public ?string $failure = null;

    /**
     * Errors name a field by the label the form shows, not by the shared "contact" attribute of the validation file.
     *
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return [
            'company' => (string) __('store.form.company'),
            'contact' => (string) __('store.form.contact'),
            'email' => (string) __('store.checkout.email'),
            'phone' => (string) __('store.checkout.phone'),
            'taxNumber' => (string) __('store.dealer.tax_number'),
            'city' => (string) __('store.dealer.city'),
            'message' => (string) __('store.dealer.message'),
        ];
    }

    public function submit(): void
    {
        $this->failure = null;
        $this->validate([
            'company' => ['required', 'string', 'max:150'],
            'contact' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'phone' => ['required', 'string', 'max:32'],
            // A number of digits alone is a Turkish tax identity; an applicant from abroad gives the VAT number of its own country (DE123456789).
            'taxNumber' => ['nullable', 'string', 'max:20', 'regex:'.(preg_match('/^[0-9]+$/', trim($this->taxNumber)) === 1 ? BillingRules::DOMESTIC_TAX_IDENTITY : BillingRules::FOREIGN_TAX_NUMBER)],
            'city' => ['nullable', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:'.config()->integer('dealers.max_message_length')],
        ]);

        $phone = $this->phoneE164($this->phone);

        if ($phone === null) {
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
        $key = 'dealer-application:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.dealer.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        app(DealerApplications::class)->submit([
            'company_name' => trim($this->company), 'contact_name' => trim($this->contact), 'email' => trim($this->email), 'phone' => $phone,
            'tax_number' => trim($this->taxNumber) === '' ? null : trim($this->taxNumber), 'city' => trim($this->city) === '' ? null : trim($this->city),
            'message' => trim($this->message) === '' ? null : trim($this->message), 'locale' => app()->getLocale(),
        ]);

        $this->reset('company', 'contact', 'email', 'phone', 'taxNumber', 'city', 'message');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.store.dealer-application-form');
    }
}
