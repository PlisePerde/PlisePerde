<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\ServiceOfferingKey;
use App\Models\Province;
use App\Models\ServiceOffering;
use App\Services\Cart\FabricSamples;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Settings\ServiceSettings;

/**
 * The facts beside a service page that depend on the shop's settings (spec 082): what a sample costs and how many a basket holds,
 * which provinces our own teams visit, whether on-site measurement and installation are on. Nothing here is stored on the page;
 * the lines are written from the settings on every request, so a change in the settings changes the page at once and the text of
 * the page never has to name a figure, a province or a price.
 *
 * @phpstan-type Facts array{title: string, lines: list<string>, route: string|null, action: string}
 */
final readonly class ServiceOfferingFacts
{
    public function __construct(
        private ServiceSettings $settings,
        private FabricSamples $samples,
        private MoneyFormatter $money,
        private BaseCurrency $currency,
        private ServiceRegionCoverage $coverage,
    ) {}

    /**
     * @return Facts
     */
    public function for(ServiceOffering $offering, string $locale): array
    {
        $key = $offering->offering_key;

        return [
            'title' => (string) __('store.service_offerings.facts.title', ['service' => (string) __('store.service_offerings.keys.'.$key->value)]),
            'lines' => match ($key) {
                ServiceOfferingKey::Sample => $this->sample($locale),
                ServiceOfferingKey::Survey => [(string) __('store.service_offerings.facts.survey.free'), ...$this->where()],
                ServiceOfferingKey::Measurement => [(string) __('store.service_offerings.facts.measurement.'.$this->offered($this->settings->measurement_enabled, $this->settings->measurement_product_id)), ...$this->where()],
                ServiceOfferingKey::Installation => [(string) __('store.service_offerings.facts.installation.'.$this->offered($this->settings->installation_enabled, $this->settings->installation_product_id)), ...$this->where()],
                ServiceOfferingKey::Project => [(string) __('store.service_offerings.facts.project.contact')],
            },
            'route' => $key->routeName(),
            'action' => (string) __('store.service_offerings.actions.'.$key->value),
        ];
    }

    /**
     * @return list<string>
     */
    private function sample(string $locale): array
    {
        if (! $this->samples->enabled()) {
            return [(string) __('store.service_offerings.facts.sample.off')];
        }

        $fee = $this->samples->feeMinor();
        $lines = [$fee === null || $fee === 0
            ? (string) __('store.service_offerings.facts.sample.free')
            : (string) __('store.service_offerings.facts.sample.fee', ['amount' => $this->money->formatMinor($fee, $this->currency->code(), $locale)])];

        if ($this->settings->sample_max_per_order !== null) {
            $lines[] = (string) __('store.service_offerings.facts.sample.max', ['max' => $this->settings->sample_max_per_order]);
        }

        return $lines;
    }

    /**
     * The provinces our own teams visit, or nothing while both on-site services are off.
     *
     * @return list<string>
     */
    private function where(): array
    {
        if (! $this->settings->installation_enabled && ! $this->settings->measurement_enabled) {
            return [];
        }

        $names = Province::namesInOrder($this->coverage->provinceCodes());

        return $names === [] ? [] : [(string) __('store.service_offerings.facts.where', ['provinces' => implode(', ', $names)])];
    }

    /**
     * How a visit is asked for: in the basket while a service product sells it, by appointment while the switch is on without one.
     */
    private function offered(bool $enabled, ?int $productId): string
    {
        return match (true) {
            ! $enabled => 'off',
            $productId === null => 'visit',
            default => 'on',
        };
    }
}
