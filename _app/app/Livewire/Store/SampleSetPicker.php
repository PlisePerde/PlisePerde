<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Actions\Cart\AddFabricSample;
use App\Exceptions\Cart\SampleOrderException;
use App\Models\Cart;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Cart\CurrentCart;
use App\Services\Cart\FabricSamples;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Store\SampleCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The fabrics of one sample set on its product page (ADR-0832, spec 100 §3): the visitor picks as many as the order still allows
 * and puts them into the cart with one button. Every fabric is added by the same action as everywhere else, so the limit of an
 * order and "each fabric once" hold here too (KAT-31, KAT-32).
 */
final class SampleSetPicker extends Component
{
    #[Locked]
    public int $productId;

    #[Locked]
    public string $locale = '';

    /** @var list<string> the value keys of the fabrics picked and not yet in the cart */
    public array $picked = [];

    /**
     * The cart this request wrote to. A guest's first sample opens the cart, and its cookie reaches the browser only with this
     * answer, so the redraw of the same request reads the cart from here and shows the fabrics as in the cart at once.
     */
    private ?Cart $writtenCart = null;

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $this->locale = app()->getLocale();
    }

    public function hydrate(): void
    {
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    public function toggle(string $key): void
    {
        if (in_array($key, $this->picked, true)) {
            $this->picked = array_values(array_diff($this->picked, [$key]));

            return;
        }

        $state = $this->state();

        if (! in_array($key, array_column($state['fabrics'], 'key'), true) || in_array($key, $state['inCart'], true)) {
            return;
        }

        if ($state['left'] !== null && count($this->picked) >= $state['left']) {
            $this->dispatch('toast', message: __('samples.limit_reached'), type: 'error');

            return;
        }

        $this->picked[] = $key;
    }

    public function addToCart(): void
    {
        if ($this->picked === []) {
            $this->dispatch('toast', message: __('samples.picker_none'), type: 'error');

            return;
        }

        $limits = app(RateLimits::class)->values('wizard_price');
        $limiter = 'sample-set:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiter, $limits['max'])) {
            $this->dispatch('toast', message: RetryAfter::append((string) __('samples.too_many'), $limiter), type: 'error');

            return;
        }

        RateLimiter::hit($limiter, $limits['decay_seconds']);
        $target = app(CurrentCart::class)->forWriting();
        $this->writtenCart = $target['cart'];
        $samples = app(FabricSamples::class);
        $added = 0;
        $lastLine = null;

        foreach ($this->picked as $key) {
            try {
                $lastLine = app(AddFabricSample::class)->handle($target['cart'], $samples->fabricOptionId($key), $target['user'], $target['token']);
            } catch (SampleOrderException $exception) {
                // The fabrics added before the refusal stay in the cart; the visitor learns why the rest did not go in.
                $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

                break;
            }

            $added++;
            $this->dispatch('analytics', payload: app(EcommerceEvents::class)->sampleRequested($key));
        }

        $this->picked = [];

        if ($added > 0 && $lastLine !== null) {
            // The mini cart opens on the last fabric added and says the same as the toast, which it then keeps off the page.
            $this->dispatch('cart-updated');
            $this->dispatch('cart-line-added', line: $lastLine->id, quantity: 1);
            $this->dispatch('toast', message: trans_choice('samples.picker_added', $added, ['count' => $added]), surface: 'cart');
        }
    }

    /**
     * The set's fabrics, the ones already in the cart and how many more this order may take (null: no limit).
     *
     * @return array{fabrics: list<array<string, mixed>>, inCart: list<string>, left: int|null}
     */
    private function state(): array
    {
        $samples = app(FabricSamples::class);
        $fabrics = array_values(array_filter(app(SampleCatalog::class)->fabrics($this->locale), fn (array $fabric): bool => $fabric['set'] === $this->productId));
        $inCart = $samples->keysIn($this->writtenCart ?? app(CurrentCart::class)->find());
        $max = $samples->maxPerOrder();

        return ['fabrics' => $fabrics, 'inCart' => $inCart, 'left' => $max === null ? null : max(0, $max - count($inCart))];
    }

    public function render(): View
    {
        $state = $this->state();
        $this->picked = array_values(array_diff($this->picked, $state['inCart']));
        $full = $state['left'] !== null && count($this->picked) >= $state['left'];

        return view('livewire.store.sample-set-picker', [
            'fabrics' => array_map(fn (array $fabric): array => $fabric + [
                'inCart' => in_array($fabric['key'], $state['inCart'], true),
                'picked' => in_array($fabric['key'], $this->picked, true),
                'blocked' => $full && ! in_array($fabric['key'], $this->picked, true) && ! in_array($fabric['key'], $state['inCart'], true),
            ], $state['fabrics']),
            'left' => $state['left'] === null ? null : max(0, $state['left'] - count($this->picked)),
            'pickedCount' => count($this->picked),
            'isOpen' => app(FabricSamples::class)->enabled(),
        ]);
    }
}
