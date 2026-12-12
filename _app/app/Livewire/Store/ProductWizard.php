<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Data\Pricing\ConfigurationError;
use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\PriceRequest;
use App\Data\Services\ServiceOffer;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Livewire\Concerns\AddsWizardToCart;
use App\Livewire\Concerns\AnnouncesCartAddition;
use App\Livewire\Concerns\EditsCartLine;
use App\Livewire\Concerns\FiltersWizardFabrics;
use App\Livewire\Concerns\ManagesWizardChoices;
use App\Livewire\Concerns\ManagesWizardLines;
use App\Livewire\Concerns\ManagesWizardRequests;
use App\Livewire\Concerns\ManagesWizardServices;
use App\Livewire\Concerns\RestoresWizardState;
use App\Livewire\Concerns\SellsStandardVariants;
use App\Livewire\Concerns\ShowsMeasureHelp;
use App\Livewire\Concerns\ShowsOptionPictures;
use App\Livewire\Concerns\ShowsSizeHelpers;
use App\Livewire\Concerns\ShowsWizardChoices;
use App\Livewire\Concerns\ShowsWizardPrices;
use App\Livewire\Concerns\ShowsWizardSummary;
use App\Livewire\Concerns\TypesSizesInUnits;
use App\Livewire\Concerns\ValidatesWizardSteps;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductOption;
use App\Services\Catalog\DimensionParser;
use App\Services\Catalog\WizardCatalog;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\WizardPriceLimiter;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\CurrentFxRate;
use App\Services\Store\WizardSteps;
use App\Settings\CartSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Component;

/**
 * Configuration wizard of a made-to-measure product (a standard product uses it to pick its variant). It holds the customer's choices and shows what the services
 * return; validation, price and rules live in ConfigurationValidator and PricingService (SHB-02). Choices live in the
 * URL as millimetres and value keys, never as amounts or ids (SHB-21, SHB-24); the open step is the browser's (SHB-25,
 * resources/js/wizard-steps.js).
 *
 * The computed methods below are read as properties, so Livewire keeps each result for the rest of the request.
 *
 * @property-read Product $product
 * @property-read list<array{group: OptionGroup, options: list<Option>}> $groups
 * @property-read list<ServiceOffer> $serviceOffers
 * @property-read bool $unavailable
 * @property-read array{breakdown: PriceBreakdown|null, errors: list<ConfigurationError>} $pricing
 * @property-read list<array{name: string, totalMinor: int}> $chosenServices
 * @property-read array<int, string> $priceEffects
 * @property-read list<int> $soldOutFabrics
 * @property-read Collection<int, ProductOption> $productOptions
 * @property-read int $maxQuantity
 * @property-read list<array{key: string, label: string, soldOut: bool}> $variantChoices
 * @property-read array{earliest: CarbonImmutable, latest: CarbonImmutable}|null $deliveryRange
 */
final class ProductWizard extends Component
{
    use AddsWizardToCart;
    use AnnouncesCartAddition;
    use EditsCartLine;
    use FiltersWizardFabrics;
    use ManagesWizardChoices;
    use ManagesWizardLines;
    use ManagesWizardRequests;
    use ManagesWizardServices;
    use RestoresWizardState;
    use SellsStandardVariants;
    use ShowsMeasureHelp;
    use ShowsOptionPictures;
    use ShowsSizeHelpers;
    use ShowsWizardChoices;
    use ShowsWizardPrices;
    use ShowsWizardSummary;
    use TypesSizesInUnits;
    use ValidatesWizardSteps;

    private const int MAX_LENGTH_DIGITS = 7;

    #[Locked]
    public int $productId;

    public ?int $widthMm = null;

    public ?int $heightMm = null;

    /** @var array<string, string> group code => option value key */
    public array $choices = [];

    public int $quantity = 1;

    /** The light class the fabric list is narrowed to; empty shows every fabric. Not part of the configuration or address. */
    public string $lightFilter = '';

    /** @var list<string> services chosen next to the product: installation, measurement (HZM-09) */
    public array $serviceKinds = [];

    public string $serviceProvinceId = '';

    public string $serviceDistrictId = '';

    public string $widthInput = '';

    public string $heightInput = '';

    /** The lengths as the address carries them: whole millimetres (SHB-21). */
    public string $widthQuery = '';

    public string $heightQuery = '';

    /**
     * Choices from the address the shop no longer offers, said once.
     *
     * @var array<string, string> group code => message
     */
    #[Locked]
    public array $droppedChoices = [];

    /** Set by the rate limiter before each render; the browser cannot clear it. */
    #[Locked]
    public bool $priceThrottled = false;

    /** The shopper's own name for the window or room this line is for; it travels with the cart line (CartService::nameRoom) and stays in the session of that product, so a refresh does not lose it. */
    #[Session(key: 'wizard-room-name-{productId}')]
    public string $roomName = '';

    /**
     * @return list<string> the names the shop offers while the shopper types the room name, in the page language
     */
    public function roomSuggestions(): array
    {
        $text = app(CartSettings::class)->room_suggestions[app()->getLocale()] ?? '';

        return array_values(array_filter(array_map(trim(...), explode(',', $text)), static fn (string $name): bool => $name !== ''));
    }

    /** The quantity of the line just added, while the "add another size" panel shows; null otherwise. */
    #[Locked]
    public ?int $addedQuantity = null;

    public string $notifyEmail = '';

    public bool $notifySent = false;

    public function centimetreText(int $millimetres): string
    {
        return app(DimensionParser::class)->toCentimetreText($millimetres, $this->decimalSeparator());
    }

    private function decimalSeparator(): string
    {
        return app(MoneyFormatter::class)->decimalSeparator(app()->getLocale());
    }

    /**
     * A visitor who opens a product in a foreign-currency zone finds the exchange rate current before the first price appears (BLG-14).
     */
    private function warmRate(): void
    {
        $zone = app(PriceDisplay::class)->zone();

        if ($zone !== null && ! app(BaseCurrency::class)->is($zone->currency_code)) {
            app(CurrentFxRate::class)->warm($zone->currency_code);
        }

        if ($this->optionPictures() !== []) {
            $this->announceOptionPictures();
        }
    }

    public function updatedWidthInput(string $value): void
    {
        $this->widthMm = $this->parseLength($value);
        $this->widthQuery = $this->widthMm === null ? '' : (string) $this->widthMm;
    }

    public function updatedHeightInput(string $value): void
    {
        $this->heightMm = $this->parseLength($value);
        $this->heightQuery = $this->heightMm === null ? '' : (string) $this->heightMm;
    }

    /**
     * @return list<array{group: OptionGroup, options: list<Option>}> the groups on the page, in the order of the product
     */
    public function visibleGroups(): array
    {
        $hidden = $this->availability()['hiddenGroups'];

        return array_values(array_filter($this->groups, static fn (array $step): bool => ! in_array($step['group']->id, $hidden, true)));
    }

    /**
     * The steps in page order: size, one per visible option group (SHB-03; groups set to share a step stay together, Q-09), the
     * services when any is offered, and the summary.
     *
     * @return list<array{type: string, valid: bool, summary: string|null, groupIds: list<int>, sizeValid?: bool}>
     */
    public function wizardSteps(): array
    {
        $errors = $this->groupErrors();
        $steps = [];
        $beforeSize = [];
        $visible = $this->visibleGroups();
        [$numbers] = app(WizardSteps::class)->numbers(array_map(static fn (array $step): array => ['id' => $step['group']->id, 'shares_previous' => $step['group']->shares_step_with_previous], $visible));

        foreach (collect($visible)->groupBy(static fn (array $step): int => $numbers[$step['group']->id]) as $rows) {
            $chosen = $rows->map(fn (array $step): ?string => $this->chosenName($step))->filter()->implode(', ');
            $entry = [
                'type' => 'group',
                'valid' => $rows->every(fn (array $step): bool => ! isset($errors[$step['group']->code_key]) && ($this->chosenName($step) !== null || ! $this->isRequiredGroup($step['group']))),
                'summary' => $chosen === '' ? null : $chosen,
                'groupIds' => array_values($rows->map(static fn (array $step): int => $step['group']->id)->all()),
            ];

            // A choice like the fitting type changes how the window is measured, so it can come before the size (W-03).
            if ($this->madeToMeasure && $rows->contains(static fn (array $step): bool => $step['group']->is_asked_before_size)) {
                $beforeSize[] = $entry;
            } else {
                $steps[] = $entry;
            }
        }

        if ($this->madeToMeasure) {
            // The first group step (mounting, profile colour) opens inside the size step as soon as the size is right.
            $merged = $steps !== [] ? array_shift($steps) : null;
            $sizeValid = $this->sizeStepIsValid();
            array_unshift($steps, [
                'type' => 'size',
                'valid' => $sizeValid && ($merged['valid'] ?? true),
                'summary' => implode(', ', array_filter([$this->sizeSummary(), $merged['summary'] ?? null])) ?: null,
                'groupIds' => $merged['groupIds'] ?? [],
                'sizeValid' => $sizeValid,
            ]);
        }

        array_unshift($steps, ...$beforeSize);

        if ($this->serviceOffers !== []) {
            $steps[] = ['type' => 'services', 'valid' => true, 'summary' => $this->chosenServices === [] ? null : implode(', ', array_column($this->chosenServices, 'name')), 'groupIds' => []];
        }

        // A made-to-measure product has no summary step: its last step carries the add button, the size rows already show the prices.
        if (! $this->madeToMeasure) {
            $steps[] = ['type' => 'summary', 'valid' => $this->pricing['breakdown'] !== null, 'summary' => null, 'groupIds' => []];
        }

        return $steps;
    }

    /**
     * The signed-in member's active customer group, whose dealer prices the page shows (B2B-18).
     */
    private function groupId(): ?int
    {
        $id = Auth::id();

        return app(CustomerGroupContext::class)->groupIdForUser(is_int($id) ? $id : null);
    }

    #[Computed]
    public function product(): Product
    {
        return Product::findOrFail($this->productId);
    }

    /**
     * The values the product offers, with its own surcharges.
     *
     * @return Collection<int, ProductOption>
     */
    #[Computed]
    public function productOptions(): Collection
    {
        return app(WizardCatalog::class)->productOptions($this->productId);
    }

    /**
     * @return list<array{group: OptionGroup, options: list<Option>}>
     */
    #[Computed]
    public function groups(): array
    {
        return app(WizardCatalog::class)->steps($this->productId);
    }

    /**
     * @return array{breakdown: PriceBreakdown|null, errors: list<ConfigurationError>}
     */
    #[Computed]
    public function pricing(): array
    {
        $request = $this->priceThrottled ? null : $this->priceRequest();

        if (! $request instanceof PriceRequest) {
            return ['breakdown' => null, 'errors' => []];
        }

        try {
            $configuration = app(ConfigurationValidator::class)->validate($request);

            return ['breakdown' => app(PricingService::class)->price($configuration, $this->groupId()), 'errors' => []];
        } catch (InvalidConfigurationException $exception) {
            return ['breakdown' => null, 'errors' => $exception->errors];
        }
    }

    /**
     * One priced render counts once against the visitor's limit; the decision is taken here, so reading `pricing` changes nothing.
     */
    public function rendering(): void
    {
        $this->priceThrottled = $this->priceRequest() instanceof PriceRequest && ! app(WizardPriceLimiter::class)->attempt((string) request()->ip(), session()->getId());
        $this->rememberTotal();
        $this->validSteps = array_column($this->wizardSteps(), 'valid');
    }

    public function render(): View
    {
        return view('livewire.store.product-wizard');
    }

    /**
     * Only complete input is priced: a size, one value per visible required group. Incomplete input shows the starting price (SHB-18).
     *
     * @param  array<string, string>|null  $choices  other choices than the visitor's, to try them against the stock
     */
    private function priceRequest(?array $choices = null): ?PriceRequest
    {
        return $this->requestFor($this->widthMm, $this->heightMm, $choices ?? $this->choices, $this->quantity);
    }

    /**
     * @param  array<string, string>  $choices
     */
    private function requestFor(?int $widthMm, ?int $heightMm, array $choices, int $quantity): ?PriceRequest
    {
        if ($this->madeToMeasure && ($widthMm === null || $heightMm === null)) {
            return null;
        }

        $optionIds = [];
        $fabricId = null;

        foreach ($this->groups as $step) {
            $valueKey = $choices[$step['group']->code_key] ?? null;

            foreach ($step['options'] as $option) {
                if ($option->value_key === $valueKey) {
                    $optionIds[] = $option->id;
                    $fabricId = $step['group']->code_key === OptionGroup::FABRIC_CODE ? $option->id : $fabricId;
                }
            }
        }

        return new PriceRequest($this->productId, $this->variantId($fabricId), $this->madeToMeasure ? $widthMm : null, $this->madeToMeasure ? $heightMm : null, $optionIds, $quantity);
    }
}
