<?php

declare(strict_types=1);

namespace App\Filament\Resources\UsageAreas\Pages;

use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Resources\UsageAreas\UsageAreaResource;
use App\Models\User;
use App\Services\Content\UsageAreaEditor;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

final class CreateUsageArea extends CreateRecord
{
    use SavesContentRecord;

    #[\Override]
    protected static string $resource = UsageAreaResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->saveContent(null, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        // A new page here is always a usage area page; the hub is made once by the seeder.
        return app(UsageAreaEditor::class)->save(null, $data, $actor);
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.pages';
    }
}
