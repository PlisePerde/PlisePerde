<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Data\Media\ResponsiveImage;
use App\Services\Store\Comparison\ProductComparison;
use App\Services\Store\Comparison\ShownProducts;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The comparison page (spec 063). The list lives in the browser, which sends only public ids; the server reads the products and
 * prints the table, and answers with their current names and addresses so the stored list follows the page's language.
 *
 * @property-read array{products: list<array{id: string, name: string, url: string, image: ResponsiveImage|null}>, rows: list<array{label: string, values: list<string>}>} $comparison
 */
final class ComparisonTable extends Component
{
    #[Locked]
    public string $locale = '';

    /** @var list<string> */
    #[Locked]
    public array $ids = [];

    #[Locked]
    public bool $loaded = false;

    /** How many picked products could not be shown. */
    #[Locked]
    public int $unavailable = 0;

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

    /**
     * @param  array<array-key, mixed>  $ids
     */
    public function show(array $ids): void
    {
        $wanted = app(ShownProducts::class)->ids($ids, config()->integer('store.compare_limit'));
        $this->ids = $wanted;
        $this->loaded = true;

        $products = $this->comparison['products'];
        $this->unavailable = count($wanted) - count($products);
        // What was sent and what can be shown: the browser keeps its list in step without undoing a change made meanwhile.
        $this->dispatch('compare-resolved', requested: array_values(array_filter($ids, is_string(...))), products: array_map(static fn (array $product): array => ['id' => $product['id'], 'name' => $product['name'], 'url' => $product['url']], $products));
        $this->ids = array_column($products, 'id');
    }

    /**
     * @return array{products: list<array{id: string, name: string, url: string, image: ResponsiveImage|null}>, rows: list<array{label: string, values: list<string>}>}
     */
    #[Computed]
    public function comparison(): array
    {
        return app(ProductComparison::class)->for($this->ids);
    }

    public function render(): View
    {
        return view('livewire.store.comparison-table', $this->comparison);
    }
}
