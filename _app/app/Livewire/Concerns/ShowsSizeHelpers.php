<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\Option;
use App\Services\Catalog\SizeFittingModels;
use App\Settings\CatalogSettings;

/**
 * What stands next to the size boxes: where to find a model that fits a size this one cannot be made in (W-10), and the
 * window drawing (W-12).
 */
trait ShowsSizeHelpers
{
    /**
     * The product's category filtered to the typed size, offered only while that size cannot be made.
     */
    public function fittingModelsUrl(): ?string
    {
        $errors = $this->sizeErrors();

        if ($this->widthMm === null || $this->heightMm === null || ($errors['width'] === null && $errors['height'] === null && $this->areaError() === null)) {
            return null;
        }

        return app(SizeFittingModels::class)->url($this->product, $this->widthMm, $this->heightMm, app()->getLocale());
    }

    /**
     * @return array{fabric: string|null, profile: string|null}|null the colours of the drawing, or null while it is not shown
     */
    public function previewColours(): ?array
    {
        if (! app(CatalogSettings::class)->wizard_preview_enabled || $this->widthMm === null || $this->heightMm === null || $this->widthMm <= 0 || $this->heightMm <= 0) {
            return null;
        }

        $colours = ['fabric' => null, 'profile' => null];

        foreach ($this->groups as $step) {
            $slot = match ($step['group']->code_key) {
                'fabric' => 'fabric',
                'profile_colour' => 'profile',
                default => null,
            };
            $chosen = $slot === null ? null : array_find($step['options'], fn (Option $option): bool => $option->value_key === ($this->choices[$step['group']->code_key] ?? null));

            if ($chosen instanceof Option && preg_match('/^#[0-9a-fA-F]{6}$/', (string) $chosen->colour_hex) === 1) {
                $colours[$slot] = $chosen->colour_hex;
            }
        }

        return $colours;
    }
}
