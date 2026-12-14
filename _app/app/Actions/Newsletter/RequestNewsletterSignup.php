<?php

declare(strict_types=1);

namespace App\Actions\Newsletter;

use App\Services\Newsletter\Newsletter;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Support\Facades\RateLimiter;

/**
 * One newsletter sign-up request (IYS-08), shared by the plain footer form and its Livewire enhancement: the address limit per
 * visitor, then the double opt-in mail. The answer never says whether the address was already subscribed.
 */
final readonly class RequestNewsletterSignup
{
    private const string LIMIT_PREFIX = 'newsletter:';

    public function __construct(private Newsletter $newsletter, private RateLimits $limits) {}

    /**
     * @return string|null the refusal to show the visitor, null when the request went through
     */
    public function handle(string $email, string $locale, ?string $ip): ?string
    {
        $limits = $this->limits->values('forms');
        $key = self::LIMIT_PREFIX.$ip;

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            return RetryAfter::append((string) __('newsletter.form.too_many'), $key);
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        $this->newsletter->request($email, $locale);

        return null;
    }
}
