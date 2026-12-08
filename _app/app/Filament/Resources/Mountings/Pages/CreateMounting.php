<?php

declare(strict_types=1);

namespace App\Filament\Resources\Mountings\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\Mountings\MountingResource;
use App\Models\User;
use App\Services\Content\MountingEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateMounting extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = MountingResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        // A new page here is always a mounting page; the hub is made once by the seeder.
        return app(MountingEditor::class)->save(null, $data, $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
