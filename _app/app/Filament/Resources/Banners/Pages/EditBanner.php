<?php

declare(strict_types=1);

namespace App\Filament\Resources\Banners\Pages;

use App\Exceptions\Content\BannerException;
use App\Filament\Resources\Banners\BannerResource;
use App\Models\Banner;
use App\Models\User;
use App\Services\Content\BannerEditor;
use App\Services\Localization\TurkishText;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class EditBanner extends EditRecord
{
    #[\Override]
    protected static string $resource = BannerResource::class;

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
        $banner = $this->getRecord();
        assert($banner instanceof Banner);

        return BannerResource::stateOf($banner);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Banner);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(BannerEditor::class)->save($record, $data, $actor);
        } catch (BannerException $exception) {
            Notification::make()->danger()->title(__('home_content.admin.banner.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper((string) $exception->locale, (string) $exception->locale)]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
