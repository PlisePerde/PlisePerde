<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes\Pages;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Services\Production\RecipeGaps;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListRecipes extends ListRecords
{
    #[\Override]
    protected static string $resource = RecipeResource::class;

    /**
     * A made-to-measure product that tracks stock cannot be sold without a recipe in force.
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        $missing = app(RecipeGaps::class)->count();

        return $missing === 0 ? null : (string) __('order_ops.recipe.missing', ['count' => $missing]);
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
