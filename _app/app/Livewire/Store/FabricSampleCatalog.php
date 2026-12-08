<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Cart\AddFabricSample;
use App\Enums\ColourFamily;
use App\Enums\LightTransmission;
use App\Exceptions\Cart\SampleOrderException;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FabricSamples;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\TurkishText;
use App\Services\Regions\BaseCurrency;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Store\SampleCatalog;
use App\ValueObjects\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The fabric sample page (G-02): every fabric with a sample, narrowed by light, colour and name, added to the cart with
 * the same rules as everywhere else (KAT-31, KAT-32).
 */
final class FabricSampleCatalog extends Component
{
    #[Locked]
    public string $locale = '';

    public string $light = '';

    public string $family = '';

    public string $search = '';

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

    public function request(string $key): void
    {
        $limits = app(RateLimits::class)->values('wizard_price');
        $limiter = 'sample-page:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, $limits['max'])) {
            $this->dispatch('toast', message: RetryAfter::append((string) __('samples.too_many'), $limiter));

            return;
        }

        RateLimiter::hit($limiter, $limits['decay_seconds']);
        $target = app(CurrentCart::class)->forWriting();

        try {
            app(AddFabricSample::class)->handle($target['cart'], app(FabricSamples::class)->fabricOptionId($key), $target['user'], $target['token']);
        } catch (SampleOrderException $exception) {
            $this->dispatch('toast', message: $exception->getMessage());

            return;
        }

        $this->dispatch('cart-updated');
        $this->dispatch('analytics', payload: app(EcommerceEvents::class)->sampleRequested($key));
        $this->dispatch('toast', message: __('product_extras.sample_added'));
    }

    public function render(): View
    {
        $all = app(SampleCatalog::class)->fabrics($this->locale);
        $text = app(TurkishText::class);
        $wanted = $text->fold(mb_substr(trim($this->search), 0, 60), $this->locale);
        $fee = app(FabricSamples::class)->feeMinor();

        return view('livewire.store.fabric-sample-catalog', [
            'fabrics' => array_values(array_filter($all, fn (array $fabric): bool => ($this->light === '' || $fabric['light'] === $this->light)
                && ($this->family === '' || $fabric['family'] === $this->family)
                && ($wanted === '' || str_contains($text->fold($fabric['name'], $this->locale), $wanted)))),
            'isEmpty' => $all === [],
            'lights' => $this->choices($all, 'light', static fn (string $value): string => (string) __('listing.light_labels.'.LightTransmission::from($value)->value)),
            'families' => $this->choices($all, 'family', static fn (string $value): string => (string) ColourFamily::from($value)->getLabel()),
            'feeText' => match (true) {
                $fee === null => null,
                $fee === 0 => (string) __('samples.free'),
                default => (string) __('samples.fee', ['amount' => app(MoneyFormatter::class)->format(Money::ofMinor($fee, app(BaseCurrency::class)->code(), 2), $this->locale)]),
            },
        ]);
    }

    /**
     * The filter values the fabrics really have; a single value narrows nothing and is left out.
     *
     * @param  list<array<string, mixed>>  $fabrics
     * @param  callable(string): string  $label
     * @return array<string, string>
     */
    private function choices(array $fabrics, string $field, callable $label): array
    {
        $values = array_values(array_unique(array_filter(array_column($fabrics, $field), is_string(...))));

        return count($values) < 2 ? [] : array_combine($values, array_map($label, $values));
    }
}
