<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Jobs\SendReviewAccessCode;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Reviews\ReviewAccess as ReviewAccessService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Settings\SecuritySettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Guest way into the review form without an invitation link (YRM-05): order number and phone, then the SMS code. A wrong pair and an
 * unknown order look the same until the code is checked, and every step shares the order-lookup rate limit.
 */
final class ReviewAccess extends Component
{
    use ChoosesPhoneCountry;
    use GuardsAgainstBots;

    public string $orderNumber = '';

    public string $phone = '';

    public string $code = '';

    /** Whether the code screen is showing. It is the same for a pair that matched and one that matched nothing: the number itself stays in the session, never in the page state the browser can read. */
    #[Locked]
    public bool $codeSent = false;

    private const string RECIPIENT_SESSION_KEY = 'review_access.recipient';

    public ?string $failure = null;

    public function requestCode(ReviewAccessService $access): void
    {
        $this->validate(['orderNumber' => ['required', 'string', 'max:20'], 'phone' => ['required', 'string', 'max:30']]);
        $this->failure = null;

        // A filled trap sees the same next screen as a pair that matched nothing; no code is sent.
        if ($this->botTrapped()) {
            $this->rememberRecipient(null);

            return;
        }

        if ($this->submittedTooFast() || $this->tooManyAttempts()) {
            return;
        }

        if (! $access->canSendCode()) {
            $this->failure = (string) __('store.review_access.unavailable');

            return;
        }

        // Counted on what was typed, matched or not, so the refusal says nothing about an order either.
        if ($this->tooManyCodes()) {
            $this->failure = (string) __('store.review_access.too_many_codes');

            return;
        }

        $recipient = $access->recipientFor($this->orderNumber, $this->phoneE164($this->phone) ?? $this->phone);
        SendReviewAccessCode::dispatch($recipient, app()->getLocale(), request()->ip());

        // The same screen follows a pair that matched nothing, so the answer does not tell which orders exist.
        $this->rememberRecipient($recipient);
    }

    public function verifyCode(ReviewAccessService $access): void
    {
        $this->validate(['code' => ['required', 'string', 'max:12']]);
        $this->failure = null;

        $recipient = session(self::RECIPIENT_SESSION_KEY);

        if (! $this->codeSent || $this->tooManyAttempts()) {
            return;
        }

        $link = is_string($recipient) ? $access->verify($this->orderNumber, $recipient, $this->code) : null;

        if ($link === null) {
            $this->failure = (string) __('store.review_access.wrong_code');

            return;
        }

        $this->redirect($link);
    }

    public function startOver(): void
    {
        session()->forget(self::RECIPIENT_SESSION_KEY);
        $this->reset('codeSent', 'code', 'failure');
    }

    private function rememberRecipient(?string $recipient): void
    {
        $recipient === null ? session()->forget(self::RECIPIENT_SESSION_KEY) : session()->put(self::RECIPIENT_SESSION_KEY, $recipient);
        $this->codeSent = true;
    }

    public function render(): View
    {
        return view('livewire.store.review-access');
    }

    private function tooManyCodes(): bool
    {
        $settings = app(SecuritySettings::class);
        $typed = $this->phoneE164($this->phone) ?? trim($this->phone);
        $key = 'review-access-code:'.hash('sha256', $typed);

        if (RateLimiter::tooManyAttempts($key, $settings->otp_max_sends)) {
            return true;
        }

        RateLimiter::hit($key, $settings->otp_send_window_minutes * 60);

        return false;
    }

    private function tooManyAttempts(): bool
    {
        $limits = app(RateLimits::class)->values('order_lookup');
        $key = 'review-access:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.review_access.too_many'), $key);

            return true;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        return false;
    }
}
