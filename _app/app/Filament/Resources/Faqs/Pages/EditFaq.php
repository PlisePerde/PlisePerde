<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Pages;

use App\Exceptions\Content\FaqException;
use App\Filament\Resources\Faqs\FaqResource;
use App\Models\Faq;
use App\Models\User;
use App\Services\Content\FaqEditor;
use App\Services\Localization\TurkishText;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class EditFaq extends EditRecord
{
    #[\Override]
    protected static string $resource = FaqResource::class;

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
        $faq = $this->getRecord();
        assert($faq instanceof Faq);

        return FaqResource::stateOf($faq);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        assert($record instanceof Faq);
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return app(FaqEditor::class)->save($record, $data, $actor);
        } catch (FaqException $exception) {
            Notification::make()->danger()->title(__('faq.admin.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper((string) $exception->locale, (string) $exception->locale)]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
