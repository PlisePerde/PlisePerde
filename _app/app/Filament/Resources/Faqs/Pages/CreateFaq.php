<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Exceptions\Content\FaqException;
use App\Filament\Resources\Faqs\FaqResource;
use App\Models\User;
use App\Services\Content\FaqEditor;
use App\Services\Localization\TurkishText;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class CreateFaq extends CreateRecord
{
    #[\Override]
    protected static string $resource = FaqResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(FaqEditor::class)->save(null, $data, $actor);
        } catch (FaqException $exception) {
            Notification::make()->danger()->title(__('faq.admin.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper((string) $exception->locale, (string) $exception->locale)]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
