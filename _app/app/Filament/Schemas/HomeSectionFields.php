<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Content\HomeSectionBlocks;
use App\Services\Content\LinkTarget;
use App\Services\Media\MediaPicker;
use App\Services\Store\FreeShippingToken;
use Closure;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Builder blocks of the home page sections of HomeSectionBlocks (A-01).
 */
final class HomeSectionFields
{
    /**
     * @return list<Block>
     */
    public static function blocks(): array
    {
        return [
            self::block('steps')->schema([self::heading(), self::items(HomeSectionBlocks::MAX_STEPS, [])]),
            self::block('features')->schema([self::heading(), self::items(HomeSectionBlocks::MAX_FEATURES, [self::icon()])]),
            self::block('ticker')->schema([
                self::items(HomeSectionBlocks::MAX_TICKER, [self::icon()])->helperText(__('home_content.admin.home_page.sections.ticker_help', ['token' => FreeShippingToken::TOKEN])),
            ]),
            self::block('store_reviews')->schema([
                self::heading(),
                Select::make('count')->label(__('home_content.admin.home_page.count'))->default(HomeSectionBlocks::DEFAULT_REVIEWS)
                    ->options(array_map(strval(...), array_combine(range(1, HomeSectionBlocks::MAX_REVIEWS), range(1, HomeSectionBlocks::MAX_REVIEWS)))),
            ])->columns(2),
            self::block('customer_photos')->schema([
                self::heading(),
                Select::make('count')->label(__('home_content.admin.home_page.count'))->default(HomeSectionBlocks::DEFAULT_PHOTOS)
                    ->options(array_map(strval(...), array_combine(range(1, HomeSectionBlocks::MAX_PHOTOS), range(1, HomeSectionBlocks::MAX_PHOTOS)))),
            ])->columns(2),
            self::block('tiles')->schema([
                self::heading(),
                Repeater::make('items')->label(__('admin.pages.items'))->schema([
                    Select::make('media_id')->label(__('content_block_fields.media'))->searchable()
                        ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                        ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && (! is_numeric($value) || ! app(MediaPicker::class)->accepts((int) $value))) {
                                $fail(__('content_block_fields.media_invalid'));
                            }
                        }),
                    TextInput::make('label')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE),
                    self::link('url'),
                ])->columns(3)->defaultItems(2)->minItems(1)->maxItems(HomeSectionBlocks::MAX_TILES)->columnSpanFull(),
            ]),
            self::block('cta')->schema([
                TextInput::make('eyebrow')->label(__('home_content.admin.home_page.sections.eyebrow'))->maxLength(HomeSectionBlocks::MAX_SHORT_LABEL),
                TextInput::make('title')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeSectionBlocks::MAX_CTA_TITLE),
                TextInput::make('button_label')->label(__('home_content.admin.home_page.sections.button_label'))->required()->maxLength(HomeSectionBlocks::MAX_SHORT_LABEL),
                self::link('button_url', __('home_content.admin.home_page.sections.button_url')),
            ])->columns(2),
        ];
    }

    private static function icon(): Select
    {
        return Select::make('icon')->label(__('home_content.admin.home_page.sections.icon'))->required()->default(HomeSectionBlocks::ICONS[0])
            ->options(collect(HomeSectionBlocks::ICONS)->mapWithKeys(static fn (string $icon): array => [$icon => (string) __('home_content.admin.home_page.sections.icons.'.$icon)])->all());
    }

    private static function link(string $name, ?string $label = null): TextInput
    {
        return TextInput::make($name)->label($label ?? __('home_content.admin.home_page.sections.button_url'))->helperText(__('home_content.admin.banner.link_help'))->required()->maxLength(LinkTarget::MAX_LENGTH)
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! LinkTarget::isValid(LinkTarget::normalise(trim($value)))) {
                    $fail(__('home_content.admin.home_page.sections.bad_link'));
                }
            });
    }

    private static function block(string $type): Block
    {
        return Block::make($type)->label(__('home_content.admin.home_page.blocks.'.$type));
    }

    private static function heading(): TextInput
    {
        return TextInput::make('title')->label(__('home_content.admin.home_page.block_title'))->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE);
    }

    /**
     * @param  list<Select>  $extra  fields in front of the title and the text of an item
     */
    private static function items(int $max, array $extra): Repeater
    {
        return Repeater::make('items')->label(__('admin.pages.items'))->schema([
            ...$extra,
            TextInput::make('title')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE),
            Textarea::make('text')->label(__('home_content.admin.home_page.sections.item_text'))->required()->rows(3)->maxLength(HomeSectionBlocks::MAX_ITEM_TEXT),
        ])->defaultItems(1)->minItems(1)->maxItems($max)->columnSpanFull();
    }
}
