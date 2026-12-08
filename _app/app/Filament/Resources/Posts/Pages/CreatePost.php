<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\Posts\PostResource;
use App\Models\User;
use App\Services\Content\PostEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreatePost extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = PostResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        return app(PostEditor::class)->save(null, $data, $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.posts';
    }
}
