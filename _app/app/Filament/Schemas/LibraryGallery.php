<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Exceptions\Media\MediaException;
use App\Filament\Resources\MediaFiles\Actions\MediaGuard;
use App\Filament\Resources\MediaFiles\Actions\MediaUploadAction;
use App\Models\Media;
use App\Services\Media\LibraryUpload;
use App\Services\Media\MediaPicker;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Spatie\MediaLibrary\HasMedia;
use Throwable;

/**
 * The pictures of a record, chosen from the media library instead of uploaded straight from the computer. The state is the ordered list
 * of media ids; the "Choose from library" modal lists the library and also uploads new files into it, so every picture passes through
 * the library. On save a chosen library file is copied onto the record (its own uuid folder, an SEO name), files taken off the list are
 * deleted from the record and the order is written.
 */
final class LibraryGallery extends Field
{
    private const string TEMP_DISK = 'local';

    private const string TEMP_DIRECTORY = 'media-library/tmp';

    #[\Override]
    protected string $view = 'filament.forms.components.library-gallery';

    protected string $collection = 'default';

    protected ?Closure $fileNameUsing = null;

    protected ?int $maxFiles = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);
        $this->dehydrated(false);

        $this->loadStateFromRelationshipsUsing(static function (self $component, Model $record): void {
            $component->rawState($component->ownMedia($record)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all());
        });

        $this->rule(static fn (self $component): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
            if ($component->maxFiles !== null && count((array) $value) > $component->maxFiles) {
                $fail(__('media_library.gallery.too_many', ['max' => $component->maxFiles]));

                return;
            }

            foreach ((array) $value as $id) {
                if (! is_numeric($id) || ! $component->mayHold((int) $id)) {
                    $fail(__('media_library.gallery.refused'));

                    return;
                }
            }
        });

        $this->saveRelationshipsUsing(static function (self $component, Model $record): void {
            if ($record instanceof HasMedia) {
                $component->saveTo($record);
            }
        });

        $this->registerActions([$this->pickAction()]);
    }

    public function collection(string $collection): static
    {
        $this->collection = $collection;

        return $this;
    }

    /**
     * The most pictures the record keeps: one makes a single-picture field, where a newly chosen picture takes the place of the old one.
     */
    public function maxFiles(int $count): static
    {
        $this->maxFiles = max(1, $count);

        return $this;
    }

    /**
     * @param  Closure(Media $source, Get $get): string  $name  the file name a copied picture gets on the record; reads the form like any field closure
     */
    public function fileNameUsing(Closure $name): static
    {
        $this->fileNameUsing = $name;

        return $this;
    }

    /**
     * What the view draws: the chosen pictures in order.
     *
     * @return list<array{id: int, name: string, url: string, fresh: bool}>
     */
    public function getItems(): array
    {
        $ids = $this->ids();
        $record = $this->getRecord();
        $found = Media::query()->whereIn('id', $ids)->get()->keyBy('id');
        $items = [];

        foreach ($ids as $id) {
            $media = $found->get($id);

            if (! $media instanceof Media) {
                continue;
            }

            $items[] = [
                'id' => $id,
                'name' => (string) ($media->name !== '' ? $media->name : $media->file_name),
                'url' => $media->hasGeneratedConversion('thumbnail') ? $media->getUrl('thumbnail') : $media->getUrl(),
                'fresh' => ! ($record instanceof Model && $this->isOn($media, $record)),
            ];
        }

        return $items;
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_unique(array_map(intval(...), array_filter((array) $this->getState(), is_numeric(...)))));
    }

    /**
     * A picture may stay on the list when it is already on the record or is a library picture that is not in the bin.
     */
    public function mayHold(int $id): bool
    {
        $record = $this->getRecord();
        $media = Media::query()->find($id);

        if (! $media instanceof Media) {
            return false;
        }

        if ($record instanceof Model && $this->isOn($media, $record)) {
            return true;
        }

        return app(MediaPicker::class)->accepts($id);
    }

    public function saveTo(HasMedia&Model $record): void
    {
        $kept = [];

        foreach ($this->ids() as $id) {
            $media = Media::query()->find($id);

            if (! $media instanceof Media || ! $this->mayHold($id)) {
                continue;
            }

            $kept[] = $this->isOn($media, $record) ? $media->id : $this->copyOnto($record, $media)->id;
        }

        foreach ($this->ownMedia($record) as $own) {
            if (! in_array($own->id, $kept, true)) {
                $own->delete();
            }
        }

        Media::setNewOrder($kept);
        $record->unsetRelation('media');
        $this->rawState($kept);
    }

    /**
     * @return Collection<int, Media>
     */
    private function ownMedia(Model $record): Collection
    {
        return $record instanceof HasMedia ? $record->getMedia($this->collection)->filter(static fn ($media): bool => $media instanceof Media)->values() : collect();
    }

    private function isOn(Media $media, Model $record): bool
    {
        return $media->model_type === $record->getMorphClass() && (int) $media->model_id === (int) $record->getKey() && $media->collection_name === $this->collection;
    }

    private function copyOnto(HasMedia&Model $record, Media $source): Media
    {
        $name = $this->fileNameUsing instanceof Closure ? (string) $this->evaluate($this->fileNameUsing, ['source' => $source]) : '';
        $copy = $source->copy($record, $this->collection, (string) config('media-library.disk_name'), $name);

        if (! $copy instanceof Media) {
            throw new \LogicException('The media model must be '.Media::class.'.');
        }

        // Made in the request: a picture without its small versions is not shown on the page, and the person who just chose it expects to see it.
        (new PerformConversionsJob(ConversionCollection::createForMedia($copy), $copy, true))->handle(app(FileManipulator::class));

        // A picture made for one language stays that language's picture.
        $copy->forceFill(['locale' => $source->locale])->save();

        return $copy;
    }

    private function recordOrNull(): ?Model
    {
        $record = $this->getRecord();

        return $record instanceof Model ? $record : null;
    }

    private function pickAction(): Action
    {
        return Action::make('pickFromLibrary')
            ->label(__('media_library.gallery.choose'))
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->modalHeading(__('media_library.gallery.heading'))
            ->modalDescription(__('media_library.gallery.hint'))
            ->modalSubmitActionLabel(__('media_library.gallery.add'))
            ->modalWidth('7xl')
            ->visible(static fn (): bool => MediaGuard::can('ViewAny'))
            ->schema(fn (): array => [
                TextInput::make('search')->label(__('media_library.gallery.search'))->live(debounce: 400)->maxLength(100),
                CheckboxList::make('chosen')
                    ->hiddenLabel()
                    ->allowHtml()
                    ->columns(['default' => 2, 'md' => 4, 'xl' => 6])
                    ->gridDirection('row')
                    ->options(fn (Get $get): array => $this->libraryOptions((string) $get('search')))
                    ->noSearchResultsMessage(__('media_library.gallery.none')),
                PublicImageUpload::apply(FileUpload::make('uploads')
                    ->label(__('media_library.gallery.upload'))
                    ->helperText(__('media_library.gallery.upload_hint'))
                    ->multiple()
                    ->maxFiles(MediaUploadAction::maxFiles())
                    ->disk(self::TEMP_DISK)->directory(self::TEMP_DIRECTORY)->visibility('private')->storeFileNamesIn('original_names')
                    ->visible(static fn (): bool => MediaGuard::can('Create'))),
            ])
            ->action(function (array $data): void {
                $stored = $this->uploadToLibrary($data);
                $chosen = array_map(intval(...), array_filter((array) ($data['chosen'] ?? []), is_numeric(...)));
                $ids = [...$this->ids(), ...array_values(array_diff([...$chosen, ...$stored], $this->ids()))];
                $this->state($this->maxFiles === null ? $ids : array_slice($ids, -$this->maxFiles));
            });
    }

    /**
     * @return array<int|string, string> media id => thumbnail markup
     */
    private function libraryOptions(string $search): array
    {
        $options = [];

        foreach (app(MediaPicker::class)->images($search, $this->recordOrNull()) as $media) {
            $url = $media->hasGeneratedConversion('thumbnail') ? $media->getUrl('thumbnail') : $media->getUrl();
            $options[$media->id] = '<span class="flex flex-col gap-1"><img src="'.e($url).'" alt="" loading="lazy" class="h-24 w-full object-cover" /><span class="truncate text-xs">'.e((string) $media->name).'</span></span>';
        }

        return $options;
    }

    /**
     * Puts the files chosen in the modal into the library first, so the library keeps every picture.
     *
     * @param  array<string, mixed>  $data
     * @return list<int> media ids
     */
    private function uploadToLibrary(array $data): array
    {
        $disk = Storage::disk(self::TEMP_DISK);
        $names = is_array($data['original_names'] ?? null) ? $data['original_names'] : [];
        $userId = Auth::id();
        $ids = [];
        $failed = 0;

        foreach ((array) ($data['uploads'] ?? []) as $path) {
            if (! is_string($path) || ! MediaGuard::can('Create')) {
                continue;
            }

            try {
                $original = is_string($names[$path] ?? null) ? $names[$path] : null;
                $ids[] = app(LibraryUpload::class)->store($disk->path($path), is_int($userId) ? $userId : null, null, null, $original)->id;
            } catch (MediaException $exception) {
                MediaGuard::refused($exception);
                $failed++;
            } catch (Throwable $exception) {
                report($exception);
                $failed++;
            } finally {
                $disk->delete($path);
            }
        }

        if ($failed > 0) {
            Notification::make()->warning()->title(trans_choice('media_library.upload_failed', $failed, ['count' => $failed]))->send();
        }

        return $ids;
    }
}
