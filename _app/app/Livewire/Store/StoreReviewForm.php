<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Reviews\ReviewException;
use App\Services\Reviews\StoreReviewService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The second part of the review invitation (OTM-42, YRM-30): one store review per order, opened by the same signed link as
 * the product reviews. The link's expiry is kept in a locked property and checked again on submit.
 *
 * @property-read bool $open
 */
final class StoreReviewForm extends Component
{
    private const array PARTS = ['delivery', 'communication', 'installation'];

    #[Locked]
    public int $orderId;

    #[Locked]
    public int $expires;

    public int $rating = 5;

    /** @var array<string, string> part => stars, empty when not rated */
    public array $parts = ['delivery' => '', 'communication' => '', 'installation' => ''];

    public string $body = '';

    public bool $anonymous = false;

    public bool $done = false;

    public function mount(int $orderId, int $expires): void
    {
        $this->orderId = $orderId;
        $this->expires = $expires;
    }

    #[Computed]
    public function open(): bool
    {
        return app(StoreReviewService::class)->isOpenFor($this->orderId);
    }

    public function submit(): void
    {
        abort_if($this->expires <= now()->getTimestamp(), 403);

        $this->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'parts' => ['array:'.implode(',', self::PARTS)],
            'parts.*' => ['nullable', 'integer', 'between:1,5'],
            'body' => ['nullable', 'string', 'max:'.config()->integer('reviews.store_review_body_max_chars')],
        ]);

        $limits = app(RateLimits::class)->values('forms');
        $key = 'store-review:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->addError('body', RetryAfter::append((string) __('store.review_form.too_many'), $key));

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        $part = fn (string $name): ?int => ($this->parts[$name] ?? '') === '' ? null : (int) $this->parts[$name];

        $reviews = app(StoreReviewService::class);

        try {
            $reviews->submit($reviews->orderOf($this->orderId), $this->rating, ['delivery' => $part('delivery'), 'communication' => $part('communication'), 'installation' => $part('installation')], $this->body, $this->anonymous, null, app()->getLocale());
        } catch (ReviewException $exception) {
            $this->addError('body', $exception->userMessage());

            return;
        }

        $this->done = true;
        unset($this->open);
    }

    public function render(): View
    {
        return view('livewire.store.store-review-form', ['partNames' => self::PARTS]);
    }
}
