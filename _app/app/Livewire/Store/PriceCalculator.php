<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Models\Product;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Pricing\CalculatorCatalog;
use App\Services\Pricing\PriceAtlas;
use App\Services\Pricing\WindowQuote;
use App\Services\Pricing\WizardPriceLimiter;
use App\Settings\ContactSettings;
use App\Settings\PricingSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * The price calculator workbench of the price calculator page (spec 104, ADR-0841): the visitor picks a model, one of its products, a
 * size in centimetres, a mounting and a quantity, and reads the sum step by step the way the cart would price it (WindowQuote, the
 * same path as the prices page's receipt). The sum can go to the product page with the wizard filled in, into a list of the home's
 * windows (kept in the session), to a copied link or to a WhatsApp message. The page's own address always stays clean (owner's decision
 * 19.12.2026, ADR-0858): a copied link carries the choices under the language's names (config/wizard.php `calculator_query`), is read
 * once when it is opened and is then taken off the address. No page draws such an address as a link (ADR-0836).
 *
 * @phpstan-import-type Window from WindowQuote
 * @phpstan-import-type CalculatorModel from CalculatorCatalog
 * @phpstan-import-type CalculatorProduct from CalculatorCatalog
 */
final class PriceCalculator extends Component
{
    private const int MM_PER_CM = 10;

    private const int MAX_CM = 1000;

    private const int MAX_WINDOWS = 20;

    public string $model = '';

    public string $product = '';

    public string $widthCm = '';

    public string $heightCm = '';

    /** A value key of the mounting group; empty keeps the product's default mounting. */
    public string $mounting = '';

    public int $quantity = 1;

    /**
     * The home's windows, as choices only; their sums are priced again on every render, so a list never shows a stale price.
     *
     * @var list<array{product: string, width: int, height: int, mounting: string, quantity: int}>
     */
    #[Session(key: 'price-calculator-windows')]
    public array $windows = [];

    /** The calculator page's own clean address, kept from the first request (an update request has another path). */
    #[Locked]
    public string $pageUrl = '';

    #[Locked]
    public string $defaultProduct = '';

    #[Locked]
    public string $defaultWidth = '';

    #[Locked]
    public string $defaultHeight = '';

    public function mount(CalculatorCatalog $catalog, PriceAtlas $atlas): void
    {
        $locale = app()->getLocale();
        $first = $catalog->models($locale)[0]['products'][0] ?? null;
        $preset = $atlas->presets()[0] ?? ['width' => 100, 'height' => 150];

        $this->pageUrl = url()->current();
        $this->defaultProduct = $first['slug'] ?? '';
        $this->defaultWidth = (string) $preset['width'];
        $this->defaultHeight = (string) $preset['height'];

        $this->readSharedChoices();
        $entry = $catalog->find($this->product, $locale);

        if ($entry === null) {
            $this->product = $this->defaultProduct;
            $entry = $catalog->find($this->product, $locale);
        }

        $this->model = $entry['model']['key'] ?? '';
        $this->widthCm = $this->centimetres($this->widthCm) === null ? $this->defaultWidth : $this->widthCm;
        $this->heightCm = $this->centimetres($this->heightCm) === null ? $this->defaultHeight : $this->heightCm;
        $this->quantity = $this->bounded($this->quantity);
        $this->windows = array_slice(array_values(array_filter($this->windows, is_array(...))), 0, self::MAX_WINDOWS);
    }

    /**
     * A model's first product; the size and the mounting stay.
     */
    public function chooseModel(string $key, CalculatorCatalog $catalog): void
    {
        foreach ($catalog->models(app()->getLocale()) as $model) {
            if ($model['key'] === $key) {
                $this->model = $key;
                $this->product = $model['products'][0]['slug'];

                return;
            }
        }
    }

    public function updatedProduct(string $slug, CalculatorCatalog $catalog): void
    {
        $entry = $catalog->find($slug, app()->getLocale());

        if ($entry === null) {
            $this->product = $this->defaultProduct;
            $entry = $catalog->find($this->product, app()->getLocale());
        }

        $this->model = $entry['model']['key'] ?? '';
    }

    public function chooseMounting(string $key): void
    {
        $this->mounting = preg_match('/^[a-z0-9_]{1,40}$/D', $key) === 1 ? $key : '';
    }

    public function changeQuantity(int $delta): void
    {
        $this->quantity = $this->bounded($this->quantity + $delta);
    }

    /**
     * One of the page's worked examples into the calculator: its size with the product the examples are priced with. The example
     * table sits outside this island and asks with a browser event.
     */
    #[On('price-calculator-example')]
    public function useExample(int $index, CalculatorCatalog $catalog): void
    {
        $examples = $catalog->examples(app()->getLocale());
        $row = $examples['rows'][$index] ?? null;

        if ($row === null || $examples['product'] === null) {
            return;
        }

        $this->product = $examples['product']['slug'];
        $this->updatedProduct($this->product, $catalog);
        $this->widthCm = (string) $row['widthCm'];
        $this->heightCm = (string) $row['heightCm'];
        $this->mounting = '';
        $this->quantity = 1;
    }

    public function addToList(): void
    {
        $width = $this->centimetres($this->widthCm);
        $height = $this->centimetres($this->heightCm);

        if ($width === null || $height === null || count($this->windows) >= self::MAX_WINDOWS) {
            return;
        }

        $this->windows[] = ['product' => $this->product, 'width' => $width, 'height' => $height, 'mounting' => $this->mounting, 'quantity' => $this->quantity];
    }

    public function removeFromList(int $index): void
    {
        $this->windows = array_values(array_filter($this->windows, static fn (int $key): bool => $key !== $index, ARRAY_FILTER_USE_KEY));
    }

    public function clearList(): void
    {
        $this->windows = [];
    }

    /**
     * To the product page with the wizard filled in: the size in millimetres, the mounting and the quantity under the wizard's own
     * address names (config/wizard.php `query`).
     */
    public function order(?int $index = null): void
    {
        $choices = $index === null
            ? ['product' => $this->product, 'width' => $this->centimetres($this->widthCm), 'height' => $this->centimetres($this->heightCm), 'mounting' => $this->mounting, 'quantity' => $this->quantity]
            : ($this->windows[$index] ?? null);
        $entry = $choices === null ? null : app(CalculatorCatalog::class)->find((string) $choices['product'], app()->getLocale());

        if ($choices === null || $entry === null) {
            return;
        }

        $this->redirect($this->orderUrl($entry['product'], $choices['width'], $choices['height'], (string) $choices['mounting'], (int) $choices['quantity']));
    }

    /**
     * The choices of a copied link; mount() checks every value the way a typed one is checked.
     */
    private function readSharedChoices(): void
    {
        $names = $this->names('calculator_query');
        $text = static function (string $name): string {
            $value = request()->query($name);

            return is_string($value) ? $value : '';
        };

        $this->product = $text($names['product']);
        $this->widthCm = $text($names['width']);
        $this->heightCm = $text($names['height']);
        $this->chooseMounting($text($names['mounting']));
        $this->quantity = (int) $text($names['quantity']);
    }

    public function render(CalculatorCatalog $catalog, WindowQuote $quotes, WizardPriceLimiter $limiter, PriceAtlas $atlas): View
    {
        $locale = app()->getLocale();
        $models = $catalog->models($locale);
        $entry = $catalog->find($this->product, $locale);
        $chosen = $entry['product'] ?? null;
        $width = $this->centimetres($this->widthCm);
        $height = $this->centimetres($this->heightCm);
        $errors = $chosen === null ? [] : $this->sizeErrors($chosen, $width, $height);
        $throttled = ! $limiter->attempt((string) request()->ip(), session()->getId());
        $product = $chosen === null || $throttled || $errors !== [] || $width === null || $height === null ? null : $catalog->product($chosen['id']);
        $window = $product instanceof Product ? $quotes->price($product, $width * self::MM_PER_CM, $height * self::MM_PER_CM, $this->mounting === '' ? null : $this->mounting, $this->quantity, $locale) : null;

        // A mounting the product does not offer falls back to its default; the address then says what was priced.
        if ($window !== null && $this->mounting !== '' && $window['mounting'] !== $this->mounting) {
            $this->mounting = '';
        }

        $updated = $atlas->updatedAt();
        $rows = $this->rows($catalog, $quotes, $locale);

        return view('livewire.store.price-calculator', [
            'models' => $models,
            'current' => $entry,
            'window' => $window,
            'sizeErrors' => $errors,
            'throttled' => $throttled,
            'unavailable' => $chosen !== null && ! $throttled && $errors === [] && $width !== null && $height !== null && $window === null,
            'mountingGroup' => $window === null ? null : collect($window['effects'])->firstWhere('code', 'mounting'),
            'freeGroups' => $window === null ? [] : array_values(array_filter($window['effects'], static fn (array $group): bool => $group['code'] !== 'mounting' && $group['values'] === [])),
            'rows' => $rows,
            'list' => $this->listTotal($rows, $quotes, $locale),
            'maxQuantity' => $this->maxQuantity(),
            'maxWindows' => self::MAX_WINDOWS,
            'updated' => $updated === null ? null : ['date' => app(ShopClock::class)->displayDate($updated, $locale), 'iso' => $updated->toDateString()],
            'shareUrl' => $this->shareUrl(),
            'sharedNames' => array_values($this->names('calculator_query')),
            'whatsappUrl' => $window === null ? null : $this->whatsappUrl($chosen, $window),
            'orderHref' => $chosen['url'] ?? null,
        ]);
    }

    /**
     * The home's windows priced again; a window whose product left the calculator or whose size is no longer made is marked.
     *
     * @return list<array{index: int, name: string, url: string, window: Window|null}>
     */
    private function rows(CalculatorCatalog $catalog, WindowQuote $quotes, string $locale): array
    {
        $rows = [];

        foreach ($this->windows as $index => $saved) {
            $entry = $catalog->find($saved['product'], $locale);
            $product = $entry === null ? null : $catalog->product($entry['product']['id']);
            $rows[] = [
                'index' => $index,
                'name' => $entry['product']['name'] ?? '',
                'url' => $entry['product']['url'] ?? '',
                'window' => $product instanceof Product ? $quotes->price($product, $saved['width'] * self::MM_PER_CM, $saved['height'] * self::MM_PER_CM, $saved['mounting'] === '' ? null : $saved['mounting'], $saved['quantity'], $locale) : null,
            ];
        }

        return $rows;
    }

    /**
     * The sum of the list's priceable windows with VAT, and its shipping, as the cart would see that order.
     *
     * @param  list<array{index: int, name: string, url: string, window: Window|null}>  $rows
     * @return array{total: string, shipping: array{free: bool, shortfall: string|null, threshold: string|null}}|null
     */
    private function listTotal(array $rows, WindowQuote $quotes, string $locale): ?array
    {
        $priced = array_values(array_filter(array_column($rows, 'window')));

        if ($priced === []) {
            return null;
        }

        return [
            'total' => $quotes->shown(array_sum(array_column($priced, 'totalGrossMinor')), $locale),
            'shipping' => $quotes->shipping(array_sum(array_column($priced, 'totalNetMinor')), $locale),
        ];
    }

    /**
     * What is wrong with the typed size for this product, by field; empty when both fit its range.
     *
     * @param  CalculatorProduct  $product
     * @return array<string, string>
     */
    private function sizeErrors(array $product, ?int $width, ?int $height): array
    {
        $errors = [];

        foreach (['width' => [$width, $product['minWidthCm'], $product['maxWidthCm']], 'height' => [$height, $product['minHeightCm'], $product['maxHeightCm']]] as $field => [$value, $min, $max]) {
            if ($value === null) {
                $errors[$field] = (string) __('store.calculator_page.size_required');
            } elseif (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
                $errors[$field] = (string) __('store.calculator_page.size_range', ['min' => $min ?? 1, 'max' => $max ?? self::MAX_CM]);
            }
        }

        return $errors;
    }

    /**
     * @param  CalculatorProduct  $product
     */
    private function orderUrl(array $product, ?int $widthCm, ?int $heightCm, string $mounting, int $quantity): string
    {
        $names = $this->names('query');
        $query = array_filter([
            $names['width'] => $widthCm === null ? null : $widthCm * self::MM_PER_CM,
            $names['height'] => $heightCm === null ? null : $heightCm * self::MM_PER_CM,
            $names['choices'] => $mounting === '' ? null : ['mounting' => $mounting],
            $names['quantity'] => $quantity > 1 ? $quantity : null,
        ], static fn (mixed $value): bool => $value !== null);

        return $product['url'].($query === [] ? '' : '?'.http_build_query($query));
    }

    /**
     * The calculator's own address with the sum's choices, for "copy the link".
     */
    private function shareUrl(): string
    {
        $names = $this->names('calculator_query');

        return $this->pageUrl.'?'.http_build_query(array_filter([
            $names['product'] => $this->product,
            $names['width'] => $this->widthCm,
            $names['height'] => $this->heightCm,
            $names['mounting'] => $this->mounting,
            $names['quantity'] => $this->quantity > 1 ? $this->quantity : '',
        ], static fn (string|int $value): bool => $value !== ''));
    }

    /**
     * A WhatsApp message to the shop with the sum, or null when the shop has no WhatsApp number.
     *
     * @param  CalculatorProduct  $product
     * @param  Window  $window
     */
    private function whatsappUrl(array $product, array $window): ?string
    {
        $phone = app(ContactSettings::class)->whatsapp_e164;
        $chat = app(WhatsAppChatLink::class);

        if (! $chat->canOpen($phone)) {
            return null;
        }

        return $chat->to($phone, (string) __('store.calculator_page.whatsapp_text', [
            'product' => $product['name'],
            'size' => $window['entered'],
            'mounting' => $window['mountingName'] ?? '-',
            'quantity' => $window['quantity'],
            'total' => $window['totalGross'],
            'link' => $this->shareUrl(),
        ]));
    }

    private function centimetres(string $value): ?int
    {
        $number = filter_var(trim($value), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_CM]]);

        return $number === false ? null : $number;
    }

    private function bounded(int $quantity): int
    {
        return min($this->maxQuantity(), max(1, $quantity));
    }

    private function maxQuantity(): int
    {
        return max(1, app(PricingSettings::class)->max_quantity);
    }

    /**
     * The address names of the language shown, or of the default language when it has none.
     *
     * @return array<string, string>
     */
    private function names(string $set): array
    {
        $all = config()->array('wizard.'.$set);

        /** @var array<string, string> */
        return $all[app()->getLocale()] ?? $all[app(Locales::class)->default()->code];
    }
}
