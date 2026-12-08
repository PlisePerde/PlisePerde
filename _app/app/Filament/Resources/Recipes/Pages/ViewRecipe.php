<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes\Pages;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\BillOfMaterial;
use App\Services\Localization\ShopClock;
use App\Services\Production\RecipeEditor;
use Filament\Resources\Pages\ViewRecord;

/**
 * One recipe version read only: what production cuts with now, or cut with before, without opening a new draft.
 */
final class ViewRecipe extends ViewRecord
{
    #[\Override]
    protected static string $resource = RecipeResource::class;

    public function getSubheading(): string
    {
        $recipe = $this->recipe();
        $activated = $recipe->getAttribute('activated_at');

        return implode(' · ', array_filter([
            'v'.$recipe->getAttribute('version'),
            (string) __('admin.recipes.statuses.'.$recipe->status),
            $activated === null ? null : __('admin.recipes.activated').': '.app(ShopClock::class)->panelDateTime($activated),
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $data + ['lines' => app(RecipeEditor::class)->linesOf($this->recipe())];
    }

    private function recipe(): BillOfMaterial
    {
        $recipe = $this->getRecord();
        assert($recipe instanceof BillOfMaterial);

        return $recipe;
    }
}
