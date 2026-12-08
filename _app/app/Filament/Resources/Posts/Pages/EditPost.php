<?php

declare(strict_types=1);

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Concerns\RefreshesAddressAfterSave;
use App\Filament\Concerns\RestoresContentRevisions;
use App\Filament\Concerns\SavesContentRecord;
use App\Filament\Concerns\SavesSeoMetadata;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Support\ContentPreviewActions;
use App\Filament\Support\DiscardDraftAction;
use App\Models\Post;
use App\Models\User;
use App\Services\Content\ContentStamp;
use App\Services\Content\PostEditor;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;

final class EditPost extends EditRecord
{
    use RefreshesAddressAfterSave;
    use RestoresContentRevisions;
    use SavesContentRecord;
    use SavesSeoMetadata;

    #[\Override]
    protected static string $resource = PostResource::class;

    /** The content as this editor opened it. */
    #[Locked]
    public string $seenVersion = '';

    protected function afterFill(): void
    {
        $post = $this->getRecord();
        assert($post instanceof Post);
        $this->seenVersion = app(ContentStamp::class)->of($post);
    }

    protected function getHeaderActions(): array
    {
        return [...ContentPreviewActions::make(), $this->revisionHistory(), DiscardDraftAction::make()];
    }

    protected function afterSave(): void
    {
        $this->persistSeoMetadata();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $post = $this->getRecord();
        assert($post instanceof Post);

        return PostResource::stateOf($post);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Post);

        return $this->saveContent($record, $data);
    }

    protected function persistContent(?Model $record, array $data, User $actor): Model
    {
        assert($record instanceof Post);

        $saved = app(PostEditor::class)->save($record, $data, $actor, $this->seenVersion !== '' ? $this->seenVersion : null);
        $this->seenVersion = app(ContentStamp::class)->of($saved);

        return $saved;
    }

    protected function contentLabelGroup(): string
    {
        return 'admin.posts';
    }
}
