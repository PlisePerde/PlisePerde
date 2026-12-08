<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Customers\CreateAccountFromOrder;
use App\Exceptions\Customers\AccountCreationException;
use App\Models\Order;
use App\Services\Legal\MembershipAcceptances;
use App\Services\Routing\CustomerPanelPaths;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Create my account" on the order page (MUS-18): the member picks only a password. The order id is locked, so the browser cannot
 * point the action at someone else's order; the page that renders this offer has already checked the order link.
 */
final class CreateAccountOffer extends Component
{
    #[Locked]
    public int $orderId = 0;

    public string $password = '';

    public string $passwordConfirmation = '';

    public bool $acceptTerms = false;

    public ?string $failure = null;

    public function create(): void
    {
        $this->failure = null;
        // The same agreement box and proof as registration (YSL-17): asked only while a text is published in this language.
        $versionId = app(MembershipAcceptances::class)->currentVersionId(app()->getLocale());
        $this->validate(
            ['password' => ['required', 'same:passwordConfirmation', Password::defaults()], 'passwordConfirmation' => ['required'], 'acceptTerms' => $versionId === null ? [] : ['accepted']],
            attributes: ['acceptTerms' => (string) __('store.legal.documents.'.MembershipAcceptances::DOCUMENT)],
        );

        $limits = app(RateLimits::class)->values('forms');
        $key = 'create-account:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.account_offer.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        try {
            $user = app(CreateAccountFromOrder::class)->handle(Order::findOrFail($this->orderId), $this->password, app()->getLocale());
        } catch (AccountCreationException $exception) {
            $this->failure = (string) __('store.account_offer.errors.'.$exception->reason);

            return;
        }

        if ($versionId !== null) {
            app(MembershipAcceptances::class)->record($user, $versionId, request()->ip(), request()->userAgent());
        }

        Auth::login($user);
        session()->regenerate();
        $panel = Filament::getPanel(app(CustomerPanelPaths::class)->panelId());
        $this->redirect($panel?->getEmailVerificationPromptUrl() ?? $panel?->getUrl() ?? url('/'));
    }

    public function render(): View
    {
        return view('livewire.store.create-account-offer', ['terms' => app(MembershipAcceptances::class)->consentLabel(app()->getLocale())]);
    }
}
