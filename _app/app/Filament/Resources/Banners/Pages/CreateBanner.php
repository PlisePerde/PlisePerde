<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners\Pages;

use App\Exceptions\Content\BannerException;
use App\Filament\Resources\Banners\BannerResource;
use App\Models\User;
use App\Services\Content\BannerEditor;
use App\Services\Localization\TurkishText;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CreateBanner extends CreateRecord
{
    #[\Override]
    protected static string $resource = BannerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(BannerEditor::class)->save(null, $data, $actor);
        } catch (BannerException $exception) {
            Notification::make()->danger()->title(__('home_content.admin.banner.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper((string) $exception->locale, (string) $exception->locale)]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
