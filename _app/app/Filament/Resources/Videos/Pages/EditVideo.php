<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Exceptions\Video\VideoException;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\User;
use App\Models\Video;
use App\Services\Video\VideoEditor;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class EditVideo extends EditRecord
{
    #[\Override]
    protected static string $resource = VideoResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $video = $this->getRecord();
        assert($video instanceof Video);

        return VideoResource::stateOf($video);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Video);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(VideoEditor::class)->save($record, $data, $actor);
        } catch (VideoException $exception) {
            Notification::make()->danger()->title(__('video_admin.errors.'.$exception->reason))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
