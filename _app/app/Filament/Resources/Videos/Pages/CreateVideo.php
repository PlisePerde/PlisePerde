<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Exceptions\Video\VideoException;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\User;
use App\Services\Video\VideoEditor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CreateVideo extends CreateRecord
{
    #[\Override]
    protected static string $resource = VideoResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(VideoEditor::class)->save(null, $data, $actor);
        } catch (VideoException $exception) {
            Notification::make()->danger()->title(__('video_admin.errors.'.$exception->reason))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
