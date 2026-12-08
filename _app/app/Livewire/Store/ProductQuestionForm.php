<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Questions\QuestionException;
use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Models\Product;
use App\Models\User;
use App\Services\Questions\ProductQuestionService;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The "ask a question" form of a product page. The trap field and the fill-time check catch bots, the shared `forms` limiter
 * slows floods, and nothing is public before a moderator answers (the success message says so).
 */
final class ProductQuestionForm extends Component
{
    use ChecksHumanToken;
    use GuardsAgainstBots;

    #[Locked]
    public int $productId;

    public string $name = '';

    public string $email = '';

    public string $question = '';

    public bool $sent = false;

    public ?string $failure = null;

    public function ask(): void
    {
        $this->failure = null;
        $this->validate(['name' => ['nullable', 'string', 'max:100'], 'email' => ['nullable', 'email', 'max:254'], 'question' => ['required', 'string', 'max:5000']]);

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'product-question:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.questions.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        $product = Product::publishedOrFail($this->productId);
        $user = Auth::user();
        $member = $user instanceof User ? $user : null;

        try {
            app(ProductQuestionService::class)->ask($product, $member instanceof User ? $member->name : $this->name, $this->email, $member?->id, $this->question, app()->getLocale());
        } catch (QuestionException $exception) {
            $this->failure = $exception->userMessage();

            return;
        }

        $this->reset('name', 'email', 'question');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.store.product-question-form');
    }
}
