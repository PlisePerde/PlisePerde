<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Models\User;
use App\Services\Questions\ProductQuestionService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Settings\GeneralSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Published questions and answers on a product page (T-4.3.05), rendered on the server so crawlers read them. The form that
 * asks a new one is its own component, loaded after the page, so its fill-time stamp belongs to the visitor.
 */
final class ProductQuestions extends Component
{
    #[Locked]
    public int $productId;

    public ?string $voteNotice = null;

    public function vote(string $publicId, bool $helpful): void
    {
        $this->voteNotice = null;
        $limits = app(RateLimits::class)->values('forms');
        $key = 'question-vote:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->voteNotice = RetryAfter::append((string) __('store.questions.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        $user = Auth::user();
        $identity = $user instanceof User ? 'user|'.$user->public_id : 'session|'.session()->getId();
        app(ProductQuestionService::class)->vote($publicId, app(ProductQuestionService::class)->voterKey($identity), $helpful);
    }

    public function render(): View
    {
        return view('livewire.store.product-questions', ['items' => app(ProductQuestionService::class)->published($this->productId), 'brandName' => app(GeneralSettings::class)->brand_name]);
    }
}
