<?php

declare(strict_types=1);

namespace App\Filament\Resources\Comparisons\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\Comparisons\ComparisonResource;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\PageEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateComparison extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = ComparisonResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        // A new page here is always a comparison page; the hub is made once by the seeder.
        return app(PageEditor::class)->save(null, [...$data, 'kind' => Page::KIND_COMPARISON_ITEM], $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
