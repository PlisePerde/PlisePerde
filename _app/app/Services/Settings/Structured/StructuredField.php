<?php

declare(strict_types=1);

namespace App\Services\Settings\Structured;

use Filament\Schemas\Components\Component;

/**
 * A nested settings value (list of records, map of maps) edited with real form components instead of a JSON document.
 */
interface StructuredField
{
    public function component(string $key, string $label): Component;

    /**
     * @param  array<mixed>  $value  the stored value
     * @return array<mixed> the form state
     */
    public function toState(array $value): array;

    /**
     * @param  array<mixed>  $state  the submitted form state
     * @param  array<mixed>  $stored  the value stored now
     * @return array<mixed> the value to store
     */
    public function fromState(array $state, array $stored): array;
}
