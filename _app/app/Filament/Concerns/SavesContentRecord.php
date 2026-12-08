<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Exceptions\Content\PageException;
use App\Models\User;
use App\Services\Localization\TurkishText;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Create and edit pages of block-based content (CMS page, blog post): the actor check, the editor call and the
 * notification for a refused save are the same, only the editor service and the label group differ.
 */
trait SavesContentRecord
{
    /**
     * Saves the record through the screen's editor service; a null record creates one.
     *
     * @param  array<string, mixed>  $data
     */
    abstract protected function persistContent(?Model $record, array $data, User $actor): Model;

    /**
     * The label group holding the `errors.{reason}` texts (`admin.pages`, `admin.posts`).
     */
    abstract protected function contentLabelGroup(): string;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function saveContent(?Model $record, array $data): Model
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User, 403);

        try {
            return $this->persistContent($record, $data, $actor);
        } catch (PageException $exception) {
            $locale = (string) $exception->locale;

            Notification::make()->danger()->title(__($this->contentLabelGroup().'.errors.'.$exception->reason, ['locale' => app(TurkishText::class)->upper($locale, $locale)]))->send();

            throw new Halt($exception->getMessage(), $exception->getCode(), $exception);
        }
    }
}
