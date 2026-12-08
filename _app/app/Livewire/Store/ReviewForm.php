<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Reviews\ReviewException;
use App\Models\Order;
use App\Rules\SafeUpload;
use App\Services\Reviews\CustomerPhotos;
use App\Services\Reviews\ReviewPhotos;
use App\Services\Reviews\ReviewService;
use App\Services\Reviews\StoreReviewService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Security\UploadImageTypes;
use App\Services\Services\FittedOrder;
use App\Settings\ReviewSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Review form opened by the signed invitation link (YRM-04, YRM-06). It lists only the lines of that order that can still be
 * reviewed and, as the second part of the invitation, the store review of the order (YRM-30). Livewire requests carry no
 * signature, so the link's expiry is kept in a locked property and checked again on submit. A review of a member's order
 * belongs to the member, so account export and anonymisation reach it (YRM-50).
 *
 * @property-read array<int, string> $lines
 */
final class ReviewForm extends Component
{
    use SubmitsStoreReview;
    use WithFileUploads;

    private const string TEMPORARY_FOLDER = 'reviews/tmp';

    #[Locked]
    public int $orderId;

    #[Locked]
    public int $expires;

    public ?int $itemId = null;

    public int $rating = 5;

    public string $title = '';

    public string $body = '';

    public bool $anonymous = false;

    /** A separate permission for the shop's photo gallery, never ticked for the visitor (A-07). */
    public bool $galleryConsent = false;

    /** @var list<mixed> */
    public array $photos = [];

    public bool $done = false;

    public function mount(int $orderId, int $expires): void
    {
        $this->orderId = $orderId;
        $this->expires = $expires;
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function lines(): array
    {
        return app(ReviewService::class)->reviewableLines($this->orderId);
    }

    public function submit(): void
    {
        abort_if($this->expires <= now()->getTimestamp(), 403);

        $reviews = app(ReviewService::class);
        $types = app(UploadImageTypes::class);

        $this->validate([
            'itemId' => ['required', 'integer', Rule::in(array_keys($this->lines))],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:'.$reviews->titleMaxChars()],
            'body' => ['nullable', 'string', 'max:'.$reviews->bodyMaxChars()],
            'photos' => ['array', 'max:'.$this->maxPhotos()],
            'photos.*' => ['image', 'mimes:'.implode(',', $types->extensions()), new SafeUpload],
        ]);

        if ($this->tooMany('body')) {
            return;
        }

        $order = app(StoreReviewService::class)->orderOf($this->orderId);

        try {
            $reviewId = $reviews->submit($order, (int) $this->itemId, $this->rating, $this->title, $this->body, $this->anonymous, $order->user_id, app()->getLocale());
        } catch (ReviewException $exception) {
            $this->addError('body', $exception->userMessage());

            return;
        }

        $photos = $this->storeTemporaryPhotos();
        app(ReviewPhotos::class)->attach($reviewId, $photos);

        if ($this->galleryConsent && $photos !== []) {
            app(CustomerPhotos::class)->allow($reviewId);
        }

        $this->done = true;
        $this->reset('itemId', 'rating', 'title', 'body', 'photos', 'galleryConsent');
        unset($this->lines);
    }

    public function maxPhotos(): int
    {
        return max(0, app(ReviewSettings::class)->max_photos);
    }

    private function tooMany(string $field): bool
    {
        $limits = app(RateLimits::class)->values('forms');
        $key = 'review:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->addError($field, RetryAfter::append((string) __('store.review_form.too_many'), $key));

            return true;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        return false;
    }

    /**
     * @return list<string> paths on the private disk that ReviewPhotos then re-encodes as WebP and moves
     */
    private function storeTemporaryPhotos(): array
    {
        $paths = [];

        foreach ($this->photos as $photo) {
            if ($photo instanceof UploadedFile) {
                $paths[] = (string) $photo->store(self::TEMPORARY_FOLDER, config()->string('reviews.photo_disk'));
            }
        }

        return $paths;
    }

    public function render(): View
    {
        $reviews = app(ReviewService::class);

        return view('livewire.store.review-form', [
            'maxPhotos' => $this->maxPhotos(),
            'accept' => implode(',', app(UploadImageTypes::class)->mimes()),
            'titleMax' => $reviews->titleMaxChars(),
            'bodyMax' => $reviews->bodyMaxChars(),
            'storeOpen' => ! app(StoreReviewService::class)->hasReview($this->orderId),
            'fitted' => app(FittedOrder::class)->is($this->orderId),
        ]);
    }
}
