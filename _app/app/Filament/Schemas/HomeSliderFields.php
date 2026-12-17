<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Content\HomeSliderBlock;
use App\Services\Content\LinkTarget;
use Closure;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The slider block of the home page editor (admin-home-slider.md). Its limits are those of HomeSliderBlock, which normalises
 * what is saved.
 */
final class HomeSliderFields
{
    public static function block(): Block
    {
        return Block::make(HomeSliderBlock::TYPE)->label(__('home_slider.admin.block'))->maxItems(1)->schema([
            Toggle::make('autoplay')->label(__('home_slider.admin.autoplay'))->helperText(__('home_slider.admin.autoplay_help'))->default(true)->inline(false),
            TextInput::make('interval')->label(__('home_slider.admin.interval'))->suffix(__('home_slider.admin.seconds'))->required()
                ->numeric()->integer()->minValue(HomeSliderBlock::MIN_INTERVAL)->maxValue(HomeSliderBlock::MAX_INTERVAL)->default(HomeSliderBlock::DEFAULT_INTERVAL),
            Repeater::make('slides')->label(__('home_slider.admin.slides'))->helperText(__('home_slider.admin.slides_help', ['max' => HomeSliderBlock::MAX_SLIDES]))
                ->schema(self::slide())->columns(2)->columnSpanFull()
                ->minItems(1)->maxItems(HomeSliderBlock::MAX_SLIDES)->defaultItems(1)->addActionLabel(__('home_slider.admin.add'))
                ->reorderableWithButtons()->cloneable()->collapsible()
                ->itemLabel(static fn (array $state): string => self::itemLabel($state)),
        ])->columns(2);
    }

    /**
     * @return list<Toggle|TextInput|Textarea|Fieldset>
     */
    private static function slide(): array
    {
        return [
            Toggle::make('is_enabled')->label(__('home_slider.admin.enabled'))->default(true)->live()->columnSpanFull(),
            TextInput::make('eyebrow')->label(__('home_slider.admin.eyebrow'))->maxLength(HomeSliderBlock::MAX_EYEBROW),
            TextInput::make('title')->label(__('home_slider.admin.title'))->required()->maxLength(HomeSliderBlock::MAX_TITLE)->live(onBlur: true),
            Textarea::make('text')->label(__('home_slider.admin.text'))->rows(3)->maxLength(HomeSliderBlock::MAX_TEXT)->columnSpanFull(),
            Fieldset::make(__('home_slider.admin.pictures'))->contained(false)->schema([
                LibraryPictureSelect::make('media_id')->label(__('home_slider.admin.desktop_image'))->helperText(__('home_slider.admin.desktop_image_help'))->live()
                    // The narrow picture is the second version of the wide one, never the only one.
                    ->required(static fn (Get $get): bool => filled($get('mobile_media_id'))),
                LibraryPictureSelect::make('mobile_media_id')->label(__('home_slider.admin.mobile_image'))->helperText(__('home_slider.admin.mobile_image_help'))->live(),
                TextInput::make('image_alt')->label(__('home_slider.admin.image_alt'))->helperText(__('home_slider.admin.image_alt_help'))->maxLength(HomeSliderBlock::MAX_ALT)
                    ->required(static fn (Get $get): bool => filled($get('media_id')))->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
            ...array_map(self::button(...), HomeSliderBlock::BUTTONS),
        ];
    }

    private static function button(string $position): Fieldset
    {
        $label = $position.'_label';
        $url = $position.'_url';

        return Fieldset::make(__('home_slider.admin.buttons.'.$position))->contained(false)->schema([
            TextInput::make($label)->label(__('home_slider.admin.button_label'))->maxLength(HomeSliderBlock::MAX_BUTTON_LABEL)->requiredWith($url),
            TextInput::make($url)->label(__('home_slider.admin.button_url'))->helperText(__('home_content.admin.banner.link_help'))->maxLength(LinkTarget::MAX_LENGTH)->requiredWith($label)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (filled($value) && (! is_string($value) || ! LinkTarget::isValid(LinkTarget::normalise(trim($value))))) {
                        $fail(__('home_content.admin.home_page.sections.bad_link'));
                    }
                }),
        ])->columns(2)->columnSpanFull();
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private static function itemLabel(array $state): string
    {
        $title = is_string($state['title'] ?? null) && trim($state['title']) !== '' ? $state['title'] : (string) __('home_slider.admin.untitled');

        return ($state['is_enabled'] ?? true) ? $title : (string) __('home_slider.admin.off_label', ['title' => $title]);
    }
}
