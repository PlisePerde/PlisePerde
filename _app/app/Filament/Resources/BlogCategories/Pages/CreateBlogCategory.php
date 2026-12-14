<?php

declare(strict_types=1);

namespace App\Filament\Resources\BlogCategories\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\BlogCategories\BlogCategoryResource;
use App\Models\User;
use App\Services\Content\BlogCategoryEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateBlogCategory extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = BlogCategoryResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        // A new page here is always a blog category page.
        return app(BlogCategoryEditor::class)->save(null, $data, $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
