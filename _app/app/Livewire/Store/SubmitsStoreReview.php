<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Reviews\ReviewException;
use App\Services\Reviews\StoreReviewService;

/**
 * The store-review part of the invitation form (YRM-30): an overall rating, optional delivery, communication and (for a
 * fitted order) installation ratings, and an optional text. Used by ReviewForm, which owns the signed order and the limiter.
 */
trait SubmitsStoreReview
{
    public ?int $storeRating = null;

    public ?int $deliveryRating = null;

    public ?int $communicationRating = null;

    public ?int $installationRating = null;

    public string $storeBody = '';

    public bool $storeDone = false;

    public function submitStoreReview(): void
    {
        abort_if($this->expires <= now()->getTimestamp(), 403);

        $this->validate([
            'storeRating' => ['required', 'integer', 'between:1,5'],
            'deliveryRating' => ['nullable', 'integer', 'between:1,5'],
            'communicationRating' => ['nullable', 'integer', 'between:1,5'],
            'installationRating' => ['nullable', 'integer', 'between:1,5'],
            'storeBody' => ['nullable', 'string', 'max:'.config()->integer('reviews.store_review_body_max_chars')],
        ]);

        if ($this->tooMany('storeRating')) {
            return;
        }

        $reviews = app(StoreReviewService::class);
        $order = $reviews->orderOf($this->orderId);
        $parts = ['delivery' => $this->deliveryRating, 'communication' => $this->communicationRating, 'installation' => $this->installationRating];

        try {
            $reviews->submit($order, (int) $this->storeRating, $parts, $this->storeBody, $this->anonymous, $order->user_id, app()->getLocale());
        } catch (ReviewException $exception) {
            $this->addError('storeRating', $exception->userMessage());

            return;
        }

        $this->storeDone = true;
    }
}
