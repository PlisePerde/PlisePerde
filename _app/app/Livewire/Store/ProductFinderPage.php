<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Store\ProductFinder;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The questions of "which blind suits me?" and the products that answer them (K-08). The answers stay in the address, so a
 * result can be shared.
 */
final class ProductFinderPage extends Component
{
    #[Locked]
    public string $locale = '';

    /** @var array<int, string> question id => chosen option id */
    #[Url(as: 's')]
    public array $answers = [];

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function hydrate(): void
    {
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    public function answer(int $question, int $option): void
    {
        $this->answers[$question] = (string) $option;
    }

    public function skip(int $question): void
    {
        unset($this->answers[$question]);
    }

    public function restart(): void
    {
        $this->answers = [];
    }

    public function render(): View
    {
        $finder = app(ProductFinder::class);
        $questions = $finder->questions($this->locale);
        $chosen = [];

        // Only an answer that belongs to its question counts, whatever the address says.
        foreach ($questions as $question) {
            $answer = (int) ($this->answers[$question['id']] ?? 0);

            if (isset($question['options'][$answer])) {
                $chosen[$question['id']] = $answer;
            }
        }

        return view('livewire.store.product-finder', ['questions' => $questions, 'chosen' => $chosen, 'cards' => $chosen === [] ? [] : $finder->matches(array_values($chosen), $this->locale)]);
    }
}
