<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Cart\AddFabricSample;
use App\Enums\ColourFamily;
use App\Exceptions\Cart\SampleOrderException;
use App\Models\Cart;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FabricSamples;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\TurkishText;
use App\Services\Regions\BaseCurrency;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Store\SampleCatalog;
use App\Services\Store\SampleSets;
use App\Settings\ServiceSettings;
use App\ValueObjects\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The fabric sample page (G-02): every fabric with a sample, grouped by the sample set of its series (ADR-0832) and narrowed by
 * series, colour and name, added to the cart with the same rules as everywhere else (KAT-31, KAT-32): a fabric goes into its own
 * set. A card shows whether its sample is in the cart or the limit is reached, and the chosen samples gather in a bar with the way
 * to the cart (017-cart design §11, DS-45q).
 */
final class FabricSampleCatalog extends Component
{
    #[Locked]
    public string $locale = '';

    public string $series = '';

    public string $family = '';

    public string $search = '';

    /**
     * The cart this request wrote to. A guest's first sample opens the cart, and its cookie reaches the browser only with this
     * answer, so the redraw of the same request reads the cart from here and marks the sample as in the cart at once.
     */
    private ?Cart $writtenCart = null;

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

    public function toggleSeries(string $value): void
    {
        $known = in_array($value, array_map(strval(...), array_column(app(SampleSets::class)->all($this->locale), 'id')), true);
        $this->series = $this->series === $value || ! $known ? '' : $value;
    }

    public function toggleFamily(string $value): void
    {
        $this->family = $this->family === $value || ColourFamily::tryFrom($value) === null ? '' : $value;
    }

    public function clearFilters(): void
    {
        $this->reset('series', 'family', 'search');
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
        $this->writtenCart = $target['cart'];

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
        $sets = app(SampleSets::class)->all($this->locale);
        $setIds = array_column($sets, 'id');
        $all = array_values(array_filter(app(SampleCatalog::class)->fabrics($this->locale), static fn (array $fabric): bool => in_array($fabric['set'], $setIds, true)));
        $samples = app(FabricSamples::class);
        $text = app(TurkishText::class);
        $wanted = $text->fold(mb_substr(trim($this->search), 0, 60), $this->locale);
        $fee = $samples->feeMinor();
        $max = $samples->maxPerOrder();
        $chosenKeys = $samples->keysIn($this->writtenCart ?? app(CurrentCart::class)->find());
        $isFull = $max !== null && count($chosenKeys) >= $max;
        $byKey = array_column($all, null, 'key');
        $families = $this->choices($all, 'family', static fn (string $value): string => (string) ColourFamily::from($value)->getLabel());
        $shown = array_values(array_filter($all, fn (array $fabric): bool => ($this->series === '' || (string) $fabric['set'] === $this->series)
            && ($this->family === '' || $fabric['family'] === $this->family)
            && ($wanted === '' || str_contains($text->fold($fabric['name'], $this->locale), $wanted))));

        $fabrics = array_map(static fn (array $fabric): array => $fabric + [
            'state' => match (true) {
                in_array($fabric['key'], $chosenKeys, true) => 'chosen',
                $isFull => 'locked',
                default => 'idle',
            },
        ], $shown);

        return view('livewire.store.fabric-sample-catalog', [
            'groups' => array_values(array_filter(array_map(static fn (array $set): array => $set + [
                'fabrics' => array_values(array_filter($fabrics, static fn (array $fabric): bool => $fabric['set'] === $set['id'])),
                'total' => count(array_filter($all, static fn (array $fabric): bool => $fabric['set'] === $set['id'])),
            ], $sets), static fn (array $group): bool => $group['fabrics'] !== [])),
            'chosen' => array_values(array_filter(array_map(static fn (string $key): ?array => $byKey[$key] ?? null, $chosenKeys))),
            'max' => $max,
            'isFull' => $isFull,
            'isFiltered' => $this->series !== '' || $this->family !== '' || $wanted !== '',
            'isEmpty' => $all === [],
            'seriesChoices' => array_values(array_filter($sets, static fn (array $set): bool => in_array($set['id'], array_column($all, 'set'), true))),
            'families' => array_map(static fn (string $value, string $label): array => ['value' => $value, 'label' => $label, 'hex' => self::familyColour($all, $value)], array_keys($families), $families),
            'facts' => $this->facts($fee, $max),
        ]);
    }

    /**
     * The terms of the page in one row (017-cart design §11): the fee, how many samples an order holds and when they leave.
     *
     * @return list<array{key: string, icon: string, text: string}>
     */
    private function facts(?int $fee, ?int $max): array
    {
        $dispatch = trim((string) (app(ServiceSettings::class)->sample_dispatch_text[$this->locale] ?? ''));

        return array_values(array_filter([
            $fee === null ? null : ['key' => 'fee', 'icon' => 'gift', 'text' => $fee === 0
                ? (string) __('samples.free')
                : (string) __('samples.fee', ['amount' => app(MoneyFormatter::class)->format(Money::ofMinor($fee, app(BaseCurrency::class)->code(), 2), $this->locale)])],
            $max === null ? null : ['key' => 'max', 'icon' => 'swatch', 'text' => (string) __('samples.max', ['count' => $max])],
            $dispatch === '' ? null : ['key' => 'dispatch', 'icon' => 'truck', 'text' => $dispatch],
        ]));
    }

    /**
     * The colour a family chip shows: the colour most fabrics of that family share, so the dot is a real fabric, never a guess.
     *
     * @param  list<array<string, mixed>>  $fabrics
     */
    private static function familyColour(array $fabrics, string $family): ?string
    {
        $colours = array_count_values(array_filter(array_map(static fn (array $fabric): ?string => $fabric['family'] === $family && is_string($fabric['colour']) ? $fabric['colour'] : null, $fabrics), is_string(...)));
        arsort($colours);

        return array_key_first($colours);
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
