<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\PriceBreakdown;
use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Pricing\PricingService;
use Livewire\Attributes\Session;

/**
 * Several sizes of one product in one visit: a finished size is folded into a short line ("Add a size"), the form starts again for the next
 * one, and the cart gets every line at once. The component declares the current size, its choices and its notices.
 */
trait ManagesWizardLines
{
    /**
     * The sizes already finished, each with its own choices, quantity and room name. They stay in the session of the product until the
     * cart takes them, so a refresh does not lose the sizes the shopper typed.
     *
     * @var list<array{width: int, height: int, choices: array<string, string>, quantity: int, room: string}>
     */
    #[Session(key: 'wizard-lines-{productId}')]
    public array $lines = [];

    /** Folds the current size into a line and opens an empty one. */
    public function addMeasure(): void
    {
        if (! $this->validConfiguration() instanceof ValidConfiguration || $this->widthMm === null || $this->heightMm === null) {
            $missing = $this->missingParts();

            $this->dispatch('toast', message: $missing === [] ? __('store.wizard.incomplete') : __('wizard.missing_toast', ['items' => implode(', ', array_column($missing, 'label'))]));

            if ($missing !== []) {
                $this->dispatch('wizard-missing', target: $missing[0]['target']);
            }

            return;
        }

        $this->lines[] = $this->currentAsLine();
        $this->resetCurrentMeasure();
        $this->dispatch('wizard-restart');
    }

    /** Brings a line back into the form; a finished size in the form is folded into a line first, an unfinished one must be finished or emptied. */
    public function editMeasure(int $index): void
    {
        if (! isset($this->lines[$index])) {
            return;
        }

        if ($this->currentMeasureHasInput()) {
            if (! $this->validConfiguration() instanceof ValidConfiguration) {
                $this->dispatch('toast', message: __('wizard.finish_current_size'));

                return;
            }

            $this->lines[] = $this->currentAsLine();
        }

        $line = $this->lines[$index];
        array_splice($this->lines, $index, 1);
        $this->widthMm = $line['width'];
        $this->heightMm = $line['height'];
        $this->widthQuery = (string) $line['width'];
        $this->heightQuery = (string) $line['height'];
        $this->widthInput = $this->centimetreText($line['width']);
        $this->heightInput = $this->centimetreText($line['height']);
        $this->choices = $line['choices'];
        $this->droppedChoices = [];
        $this->quantity = $line['quantity'];
        $this->roomName = $line['room'];
        $this->addedQuantity = null;
        $this->dispatch('wizard-restart');
    }

    public function removeMeasure(int $index): void
    {
        array_splice($this->lines, $index, 1);
    }

    public function currentMeasureHasInput(): bool
    {
        return $this->widthMm !== null || $this->heightMm !== null || $this->choices !== [] || $this->widthInput !== '' || $this->heightInput !== '';
    }

    /**
     * @return array{width: int, height: int, choices: array<string, string>, quantity: int, room: string}
     */
    private function currentAsLine(): array
    {
        return ['width' => (int) $this->widthMm, 'height' => (int) $this->heightMm, 'choices' => $this->choices, 'quantity' => $this->quantity, 'room' => trim($this->roomName)];
    }

    private function resetCurrentMeasure(): void
    {
        $this->widthMm = $this->heightMm = null;
        $this->widthInput = $this->heightInput = $this->widthQuery = $this->heightQuery = '';
        $this->choices = [];
        $this->droppedChoices = [];
        $this->quantity = 1;
        $this->roomName = '';
        $this->addedQuantity = null;
    }

    /**
     * @param  array{width: int, height: int, choices: array<string, string>, quantity: int, room: string}  $line
     */
    private function requestForLine(array $line): ?PriceRequest
    {
        return $this->requestFor($line['width'], $line['height'], $line['choices'], $line['quantity']);
    }

    /**
     * What each finished line reads and costs, for the list the shopper sees.
     *
     * @return list<array{size: string, choices: string, quantity: int, room: string, total: string|null}>
     */
    public function lineRows(): array
    {
        $rows = [];

        foreach ($this->lines as $line) {
            $breakdown = $this->priceLine($line);
            $names = [];

            foreach ($this->visibleGroups() as $step) {
                foreach ($step['options'] as $option) {
                    if (($line['choices'][$step['group']->code_key] ?? null) === $option->value_key) {
                        $names[] = $option->translatedOrDefault('name', app()->getLocale()) ?? $option->value_key;
                    }
                }
            }

            $rows[] = [
                'size' => (string) __('wizard.size_value', ['width' => $this->centimetreText($line['width']), 'height' => $this->centimetreText($line['height'])]),
                'choices' => implode(', ', $names),
                'quantity' => $line['quantity'],
                'room' => $line['room'],
                'total' => $breakdown instanceof PriceBreakdown ? $this->formatMoney($this->money($this->totalsFor($breakdown, $this->saleFor($breakdown), [])['line'])) : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array{width: int, height: int, choices: array<string, string>, quantity: int, room: string}  $line
     */
    private function priceLine(array $line): ?PriceBreakdown
    {
        $request = $this->requestForLine($line);

        if (! $request instanceof PriceRequest) {
            return null;
        }

        try {
            return app(PricingService::class)->price(app(ConfigurationValidator::class)->validate($request), $this->groupId());
        } catch (InvalidConfigurationException) {
            return null;
        }
    }

    /** The shown total of every finished line, with the current one when it is complete; null when nothing is priced. */
    public function allMeasuresTotal(): ?string
    {
        if ($this->lines === []) {
            return null;
        }

        $sum = 0;

        foreach ($this->lines as $line) {
            $breakdown = $this->priceLine($line);
            $sum += $breakdown instanceof PriceBreakdown ? $this->totalsFor($breakdown, $this->saleFor($breakdown), [])['line'] : 0;
        }

        $current = $this->pricing['breakdown'];
        $sum += $current instanceof PriceBreakdown ? $this->totalsFor($current, $this->saleFor($current), [])['line'] : 0;

        return $this->formatMoney($this->money($sum));
    }
}
