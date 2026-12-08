<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes\Pages;

use App\Exceptions\Production\RecipeEditorException;
use App\Filament\Resources\Recipes\RecipeResource;
use App\Services\Production\RecipeEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class CreateRecipe extends CreateRecord
{
    #[\Override]
    protected static string $resource = RecipeResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $lines = array_values(array_filter((array) $data['lines'], is_array(...)));

        try {
            return app(RecipeEditor::class)->saveDraft(null, (int) $data['product_id'], is_string($data['notes'] ?? null) ? $data['notes'] : null, $lines, Auth::id());
        } catch (RecipeEditorException $exception) {
            throw ValidationException::withMessages(['data.lines' => $exception->userMessage()]);
        }
    }
}
