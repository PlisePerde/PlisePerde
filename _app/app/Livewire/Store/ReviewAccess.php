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

    /** The number the code was asked for; empty while the form has not been sent, and also set (but never used) for a pair that matched nothing. */
    #[Locked]
    public string $recipient = '';

    public ?string $failure = null;

    public function requestCode(ReviewAccessService $access): void
    {
        $this->validate(['orderNumber' => ['required', 'string', 'max:20'], 'phone' => ['required', 'string', 'max:30']]);
        $this->failure = null;

        // A filled trap sees the same next screen as a pair that matched nothing; no code is sent.
        if ($this->botTrapped()) {
            $this->recipient = 'none';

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
        $this->recipient = $recipient ?? 'none';
    }

    public function verifyCode(ReviewAccessService $access): void
    {
        $this->validate(['code' => ['required', 'string', 'max:12']]);
        $this->failure = null;

        if ($this->recipient === '' || $this->tooManyAttempts()) {
            return;
        }

        $link = $this->recipient === 'none' ? null : $access->verify($this->orderNumber, $this->recipient, $this->code);

        if ($link === null) {
            $this->failure = (string) __('store.review_access.wrong_code');

            return;
        }

        $this->redirect($link);
    }

    public function startOver(): void
    {
        $this->reset('recipient', 'code', 'failure');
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
