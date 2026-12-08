<?php

declare(strict_types=1);

namespace App\Filament\Resources\Recipes\Pages;

use App\Exceptions\Production\RecipeEditorException;
use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\BillOfMaterial;
use App\Services\Production\RecipeEditor;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

final class EditRecipe extends EditRecord
{
    #[\Override]
    protected static string $resource = RecipeResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $recipe = $this->getRecord();
        abort_unless($recipe instanceof BillOfMaterial && RecipeResource::isDraft($recipe), 403);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $recipe = $this->getRecord();
        assert($recipe instanceof BillOfMaterial);

        return $data + ['lines' => app(RecipeEditor::class)->linesOf($recipe)];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof BillOfMaterial);
        $lines = array_values(array_filter((array) $data['lines'], is_array(...)));

        try {
            return app(RecipeEditor::class)->saveDraft($record, $record->product_id, is_string($data['notes'] ?? null) ? $data['notes'] : null, $lines, Auth::id());
        } catch (RecipeEditorException $exception) {
            throw ValidationException::withMessages(['data.lines' => $exception->userMessage()]);
        }
    }
}
