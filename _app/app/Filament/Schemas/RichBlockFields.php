<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Content\RichBlocks;
use App\Services\Media\MediaPicker;
use Closure;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * The fields of the block types of RichBlocks, shared by the boxes of the content editor and the home page blocks.
 */
final class RichBlockFields
{
    public static function imageText(): Block
    {
        return Block::make('image_text')->label(__('content_block_fields.image_text'))->schema(self::imageTextFields())->columns(2);
    }

    /**
     * @return list<Component>
     */
    public static function imageTextFields(): array
    {
        return [
            self::mediaField(),
            Select::make('side')->label(__('content_block_fields.side'))->required()->default(RichBlocks::SIDES[0])
                ->options(collect(RichBlocks::SIDES)->mapWithKeys(static fn (string $side): array => [$side => (string) __('content_block_fields.sides.'.$side)])->all()),
            TextInput::make('title')->label(__('content_block_fields.title'))->maxLength(255),
            RichTextField::make('text')->label(__('content_block_fields.text'))->required()->maxLength(RichBlocks::MAX_TEXT),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function imageFields(): array
    {
        return [self::mediaField(), TextInput::make('caption')->label(__('content_block_fields.picture_caption'))->maxLength(255)];
    }

    /**
     * @return list<Component>
     */
    public static function tableFields(): array
    {
        return [
            TextInput::make('caption')->label(__('content_block_fields.caption'))->maxLength(255),
            Textarea::make('columns')->label(__('content_block_fields.columns'))->helperText(__('content_block_fields.columns_hint', ['max' => RichBlocks::MAX_COLUMNS]))->required()->rows(3)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (RichBlocks::table(['columns' => $value, 'rows' => [['cells' => 'x']]]) === null) {
                        $fail(__('content_block_fields.table_needs'));
                    }
                }),
            Repeater::make('rows')->label(__('content_block_fields.rows'))->helperText(__('content_block_fields.source_hint'))->schema([
                Textarea::make('cells')->label(__('content_block_fields.cells'))->helperText(__('content_block_fields.cells_hint'))->required()->rows(3),
            ])->defaultItems(1)->minItems(1)->maxItems(RichBlocks::MAX_ROWS),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function faqFields(): array
    {
        return [
            Repeater::make('items')->label(__('content_block_fields.questions'))->schema([
                TextInput::make('question')->label(__('content_block_fields.question'))->required()->maxLength(500),
                RichTextField::make('answer')->label(__('content_block_fields.answer'))->required(),
            ])->defaultItems(1)->minItems(1),
        ];
    }

    /**
     * @return list<Component>
     */
    public static function contactFields(): array
    {
        return [TextInput::make('title')->label(__('content_block_fields.title'))->helperText(__('content_block_fields.contact_hint'))->maxLength(255)];
    }

    private static function mediaField(): Select
    {
        return self::mediaSelect('media_id')->required();
    }

    /**
     * A picker of the media library images (neither binned nor archived).
     */
    public static function mediaSelect(string $name): Select
    {
        return Select::make($name)->label(__('content_block_fields.media'))->helperText(__('content_block_fields.media_hint'))->searchable()
            ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_numeric($value) || ! app(MediaPicker::class)->accepts((int) $value)) {
                    $fail(__('content_block_fields.media_invalid'));
                }
            });
    }
}
