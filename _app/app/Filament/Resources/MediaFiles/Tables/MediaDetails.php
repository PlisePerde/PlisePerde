<?php

declare(strict_types=1);

namespace App\Filament\Resources\MediaFiles\Tables;

use App\Filament\Support\MediaUseRows;
use App\Listeners\RecordUploadedImageDetails;
use App\Models\Media;
use App\Models\MediaLibraryItem;
use App\Models\User;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Media\MediaConversionStatus;
use App\Services\Media\MediaUsage;
use Filament\Actions\Action;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Number;
use Livewire\Component;

/**
 * The detail window of one library file (ICR-48): preview, type, size, resolution, upload date and person, conversion state, tags,
 * address to copy, texts per language and every place the file is used (ICR-46).
 */
final class MediaDetails
{
    public static function action(): Action
    {
        return Action::make('details')->label(__('media_library.details'))->icon(Heroicon::OutlinedInformationCircle)->modalSubmitAction(false)->modalCancelActionLabel(__('media_library.close'))
            ->modalHeading(static fn (Media $record): string => $record->file_name)
            ->modalContent(static fn (Media $record, HasSchemas&Component $livewire): Htmlable => self::schema($record, $livewire));
    }

    private static function schema(Media $media, HasSchemas&Component $livewire): Schema
    {
        $uses = app(MediaUsage::class)->uses($media);
        $tags = $media->tags()->orderBy('name')->pluck('name')->all();

        return Schema::make($livewire)->record($media)->components([
            ImageEntry::make('preview')->hiddenLabel()->state($media->getUrl())->imageHeight('12rem')->visible(str_starts_with((string) $media->mime_type, 'image/')),
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextEntry::make('mime_type')->label(__('media_library.type')),
                TextEntry::make('size')->label(__('media_library.size'))->state(Number::fileSize($media->size)),
                TextEntry::make('resolution')->label(__('media_admin.resolution'))->state(self::resolution($media))->placeholder('—'),
                TextEntry::make('created_at')->label(__('media_library.uploaded_at'))->state($media->created_at === null ? null : app(ShopClock::class)->panelDateTime($media->created_at)),
                TextEntry::make('uploader')->label(__('media_admin.uploaded_by'))->state(self::uploader($media))->placeholder('—'),
                TextEntry::make('conversions')->label(__('media_admin.conversions'))->state(self::conversions($media)),
                TextEntry::make('tag_names')->label(__('media_admin.tags'))->state($tags === [] ? null : $tags)->badge()->placeholder('—'),
                TextEntry::make('uses_summary')->label(__('media_library.uses'))->state($uses === [] ? __('media_library.unused') : trans_choice('media_library.used_in', count($uses), ['count' => count($uses)])),
                TextEntry::make('url')->label(__('media_library.url'))->state($media->getUrl())->copyable()->columnSpanFull(),
            ]),
            Grid::make(['default' => 1, 'sm' => 2])->schema(self::textEntries($media)),
            RepeatableEntry::make('use_rows')->hiddenLabel()->visible($uses !== [])->contained(false)->maxItemsForProcessing(200)
                ->state(MediaUseRows::of($uses))
                ->schema([TextEntry::make('place')->hiddenLabel()->url(static fn (TextEntry $component): ?string => data_get($component->getContainer()->getConstantState(), 'url'))]),
        ]);
    }

    private static function resolution(Media $media): ?string
    {
        $width = $media->getCustomProperty('width');
        $height = $media->getCustomProperty('height');

        return is_int($width) && is_int($height) ? $width.' × '.$height.' px' : null;
    }

    private static function uploader(Media $media): ?string
    {
        $id = $media->getCustomProperty(RecordUploadedImageDetails::UPLOADER_PROPERTY);

        if (! is_int($id)) {
            $owner = $media->model;
            $id = $owner instanceof MediaLibraryItem ? $owner->created_by_user_id : null;
        }

        return is_int($id) ? User::query()->find($id)?->name : null;
    }

    private static function conversions(Media $media): string
    {
        $status = app(MediaConversionStatus::class)->of($media);

        return match (true) {
            $status['expected'] === 0 => (string) __('media_admin.conversions_none'),
            $status['done'] >= $status['expected'] => (string) __('media_admin.conversions_done'),
            default => (string) __('media_admin.conversions_missing', ['done' => $status['done'], 'expected' => $status['expected']]),
        };
    }

    /**
     * The alt text and the title of every active language, so a file is checked in one place.
     *
     * @return list<TextEntry>
     */
    private static function textEntries(Media $media): array
    {
        $entries = [];

        foreach (app(Locales::class)->codes() as $code) {
            foreach (['alt' => 'alt', 'title' => 'title_field'] as $property => $label) {
                $entries[] = TextEntry::make($property.'_'.$code)->label(__('media_library.'.$label).' ('.$code.')')->state($media->localizedText($property, $code))->placeholder('—');
            }
        }

        return $entries;
    }
}
