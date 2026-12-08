<?php

declare(strict_types=1);

namespace App\Filament\Resources\Systems\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\Systems\SystemResource;
use App\Models\Page;
use App\Models\User;
use App\Services\Content\PageEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateSystem extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = SystemResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        // A new page here is always a system page; the hub is made once by the seeder.
        return app(PageEditor::class)->save(null, [...$data, 'kind' => Page::KIND_SYSTEM], $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
