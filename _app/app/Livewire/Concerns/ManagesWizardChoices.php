<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\SizeLimits;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\OptionRule;
use App\Services\Catalog\WizardCatalog;
use App\Services\Pricing\EffectiveSizeLimits;
use App\Services\Pricing\OptionAvailability;

/**
 * The visitor's choices in the wizard: what may be picked, what the rules block, hide or refuse, and what size the choices
 * allow. The component declares `choices`, `droppedChoices`, `widthMm`, `heightMm`, `product` and `groups`,
 * and ShowsWizardChoices answers `unorderableForStock()`.
 */
trait ManagesWizardChoices
{
    public function choose(string $group, string $valueKey): void
    {
        $step = collect($this->groups)->first(static fn (array $step): bool => $step['group']->code_key === $group);
        $option = $step === null ? null : collect($step['options'])->first(static fn (Option $option): bool => $option->value_key === $valueKey);

        // a blocked, hidden, unproducible or sold-out choice is never taken, even when the request is made by hand
        if ($option instanceof Option && ($this->isUnavailable($option, $this->availability()) || in_array($option->id, $this->unorderableForStock(), true))) {
            return;
        }

        unset($this->droppedChoices[$group]);

        $this->choices = $this->clearHiddenChoices($this->knownChoices([...$this->choices, $group => $valueKey]));
        $this->announceOptionPictures();
        $this->dispatch('wizard-advance');
    }

    /**
     * What the rules block or hide for the choices made so far.
     *
     * @return array{blocked: array<int, string>, causes: array<int, OptionRule>, hiddenGroups: list<int>, unmapped: list<int>}
     */
    public function availability(): array
    {
        return app(OptionAvailability::class)->for($this->product, $this->chosenOptionIds(), $this->widthMm, $this->heightMm);
    }

    /**
     * Whether the rules block the value, hide its group, or it cannot be produced yet (URT-03).
     *
     * @param  array{blocked: array<int, string>, hiddenGroups: list<int>, unmapped: list<int>}  $availability
     */
    private function isUnavailable(Option $option, array $availability): bool
    {
        return isset($availability['blocked'][$option->id]) || in_array($option->option_group_id, $availability['hiddenGroups'], true) || in_array($option->id, $availability['unmapped'], true);
    }

    /**
     * Whether the chosen value of a step is one the other choices (or the size) now refuse.
     *
     * @param  array{group: OptionGroup, options: list<Option>}  $step
     * @param  array<int, string>  $blocked
     */
    public function hasConflict(array $step, array $blocked): bool
    {
        $chosen = $this->choices[$step['group']->code_key] ?? null;

        return array_any($step['options'], static fn (Option $option): bool => $option->value_key === $chosen && isset($blocked[$option->id]));
    }

    /**
     * The size window for the current choices: product limits narrowed by mechanism and other options (T-2.1.08).
     */
    public function sizeLimits(): SizeLimits
    {
        return app(EffectiveSizeLimits::class)->for($this->product, $this->chosenOptionIds());
    }

    /**
     * @return list<int>
     */
    public function chosenOptionIds(): array
    {
        $ids = [];

        foreach ($this->groups as $step) {
            $valueKey = $this->choices[$step['group']->code_key] ?? null;

            foreach ($step['options'] as $option) {
                if ($option->value_key === $valueKey) {
                    $ids[] = $option->id;
                }
            }
        }

        return $ids;
    }

    /**
     * A choice another choice has made invalid is kept and shown as an error: only a group whose `visible_when` condition ended,
     * and a value that cannot be produced any more (URT-03), lose their place, because they are not on screen (KAT-25).
     *
     * @param  array<string, string>  $choices
     * @return array<string, string>
     */
    private function clearHiddenChoices(array $choices): array
    {
        $this->choices = $choices;
        $availability = $this->availability();

        foreach ($this->groups as $step) {
            $valueKey = $choices[$step['group']->code_key] ?? null;
            $gone = array_any($step['options'], static fn (Option $option): bool => $option->value_key === $valueKey && in_array($option->id, $availability['unmapped'], true));

            if ($gone || in_array($step['group']->id, $availability['hiddenGroups'], true)) {
                unset($choices[$step['group']->code_key]);
            }
        }

        return $choices;
    }

    /**
     * The choices read from the address. An unknown value of a group is ignored and the group's default takes its place, so
     * an old or mistyped link still opens a usable page (SHB-23, catalog.md edge case "unknown value_key").
     *
     * @param  array<array-key, mixed>  $requested
     * @return array<string, string>
     */
    private function choicesFromAddress(array $requested): array
    {
        $known = $this->knownChoices($requested);
        $unknown = array_filter($this->groups, static fn (array $step): bool => array_key_exists($step['group']->code_key, $requested) && ! array_key_exists($step['group']->code_key, $known));
        $defaults = $unknown === [] ? [] : app(WizardCatalog::class)->defaults($this->productId);

        foreach ($unknown as $step) {
            $code = $step['group']->code_key;
            $default = array_find($step['options'], static fn (Option $option): bool => $option->id === ($defaults[$step['group']->id] ?? 0));

            if ($default instanceof Option) {
                $known[$code] = $default->value_key;
            }
        }

        return $known;
    }

    /**
     * Unknown groups and values in the URL are ignored (SHB-23).
     *
     * @param  array<array-key, mixed>  $choices
     * @return array<string, string>
     */
    private function knownChoices(array $choices): array
    {
        $known = [];

        foreach ($this->groups as $step) {
            $value = $choices[$step['group']->code_key] ?? null;

            if (is_string($value) && collect($step['options'])->contains(static fn (Option $option): bool => $option->value_key === $value)) {
                $known[$step['group']->code_key] = $value;
            }
        }

        return $known;
    }
}
