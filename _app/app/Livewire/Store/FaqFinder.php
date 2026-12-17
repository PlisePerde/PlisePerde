<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Services\Faq\FaqQuestionService;
use App\Services\Faq\FaqSearch;
use App\Services\Faq\FaqTargets;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Seo\SeoMetaResolver;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The FAQ search under a page's questions (spec 097): it looks through every question and answer of the site and names the page
 * each answer stands on. When nothing fits, the visitor sends the question with a name and an e-mail; the trap field, the fill
 * time, the human check and the shared `forms` limiter keep bots out, and the answer arrives by e-mail.
 */
final class FaqFinder extends Component
{
    use ChecksHumanToken;
    use GuardsAgainstBots;

    /** The site address the finder stands on; the answer e-mail leads back to it. */
    #[Locked]
    public string $askedOn = '';

    /** The SEO target whose FAQ list the finder shows before a search (`SeoTarget::key()`). */
    #[Locked]
    public string $target = '';

    public string $query = '';

    public bool $asking = false;

    public string $name = '';

    public string $email = '';

    public string $question = '';

    public bool $sent = false;

    public ?string $failure = null;

    public function mount(string $askedOn, string $target): void
    {
        $this->askedOn = $askedOn;
        $this->target = $target;
    }

    /**
     * Opens the form with what the visitor searched for, so the question need not be typed twice.
     */
    public function startAsking(): void
    {
        $this->asking = true;
        $this->sent = false;
        $this->question = $this->question !== '' ? $this->question : mb_substr(trim($this->query), 0, config()->integer('faq.question_max_chars'));
    }

    public function send(): void
    {
        $this->failure = null;
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'question' => ['required', 'string', 'max:'.config()->integer('faq.question_max_chars')],
        ], [], [
            'name' => __('faq_finder.form.name'),
            'email' => __('faq_finder.form.email'),
            'question' => __('faq_finder.form.question'),
        ]);

        if ($this->botTrapped()) {
            $this->finish();

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'faq-question:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('faq_finder.form.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        app(FaqQuestionService::class)->ask($this->name, $this->email, $this->question, app()->getLocale(), $this->askedOn === '' ? null : $this->askedOn);
        $this->finish();
    }

    public function render(FaqSearch $search, FaqTargets $targets, SeoMetaResolver $seo): View
    {
        $locale = app()->getLocale();
        $searching = $search->searchable($this->query);
        $results = $searching ? $search->find($this->query, $locale) : [];
        $target = $targets->resolve($this->target);

        return view('livewire.store.faq-finder', [
            'searching' => $searching,
            'results' => $results,
            'items' => $target === null ? [] : $seo->faqOf($seo->row($target, $locale)),
            'entries' => array_map(static fn (array $result, int $index): array => [
                'id' => (string) ($index + 1),
                'title' => $result['question'],
                'body' => new HtmlString(view('livewire.store.partials.faq-answer', $result)->render()),
                // The best match opens at once: the visitor reads the answer without a second step.
                'open' => $index === 0,
            ], $results, array_keys($results)),
        ]);
    }

    private function finish(): void
    {
        $this->reset('name', 'email', 'question', 'asking');
        $this->sent = true;
    }
}
