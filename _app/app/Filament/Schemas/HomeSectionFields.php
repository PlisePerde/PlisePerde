<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Enums\LightTransmission;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Services\Content\GalleryPhotoChoices;
use App\Services\Content\HomeFabricFinder;
use App\Services\Content\HomeSectionBlocks;
use App\Services\Content\LinkTarget;
use App\Services\Content\LiveFacts;
use App\Services\Content\TranslatedChoices;
use App\Services\Media\MediaPicker;
use App\Services\Store\FreeShippingToken;
use Closure;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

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
                self::heading()->helperText(__('home_content.admin.home_page.store_reviews.title_help')),
                TextInput::make('products_title')->label(__('home_content.admin.home_page.store_reviews.products_title'))->helperText(__('home_content.admin.home_page.store_reviews.products_title_help'))->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE),
                Select::make('count')->label(__('home_content.admin.home_page.store_reviews.count'))->default(HomeSectionBlocks::DEFAULT_REVIEWS)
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
                    self::picture(),
                    TextInput::make('label')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE),
                    self::link('url'),
                ])->columns(3)->defaultItems(2)->minItems(1)->maxItems(HomeSectionBlocks::MAX_TILES)->columnSpanFull(),
            ]),
            self::fabricFinder(),
            self::gallery(),
            self::block('article')->schema([
                self::heading()->required(),
                ContentEditorField::make('blocks', (string) __('home_content.admin.home_page.article.content'))->required()
                    ->helperText(__('content_block_fields.editor.hint').' '.__('home_content.admin.home_page.article.tokens_help', ['tokens' => implode(' ', LiveFacts::TOKENS)])),
            ])->columns(1),
            self::block('about')->schema([
                self::heading()->required(),
                TextInput::make('subtitle')->label(__('home_content.admin.home_page.about.subtitle'))->helperText(__('home_content.admin.home_page.about.subtitle_help'))->maxLength(HomeSectionBlocks::MAX_ITEM_TITLE),
                Textarea::make('text')->label(__('home_content.admin.home_page.about.text'))->helperText(__('home_content.admin.home_page.about.text_help'))->rows(8)->required()->maxLength(HomeSectionBlocks::MAX_ABOUT_TEXT),
            ])->columns(1),
            self::block('cta')->schema([
                TextInput::make('eyebrow')->label(__('home_content.admin.home_page.sections.eyebrow'))->maxLength(HomeSectionBlocks::MAX_SHORT_LABEL),
                TextInput::make('title')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeSectionBlocks::MAX_CTA_TITLE),
                TextInput::make('button_label')->label(__('home_content.admin.home_page.sections.button_label'))->required()->maxLength(HomeSectionBlocks::MAX_SHORT_LABEL),
                self::link('button_url', __('home_content.admin.home_page.sections.button_url')),
            ])->columns(2),
        ];
    }

    /**
     * The fabric finder (spec 094): needs, each with one or two categories that answer it. Names, addresses and pictures come from the
     * categories; the editor writes only the words of the choice.
     */
    private static function fabricFinder(): Block
    {
        $categories = static fn (): TranslatedChoices => app(TranslatedChoices::class);

        return self::block(HomeFabricFinder::TYPE)->schema([
            TextInput::make('title')->label(__('home_content.admin.home_page.block_title'))->helperText(__('home_content.admin.home_page.finder.title_help'))->maxLength(HomeFabricFinder::MAX_TITLE),
            Textarea::make('intro')->label(__('home_content.admin.home_page.finder.intro'))->rows(2)->maxLength(HomeFabricFinder::MAX_INTRO),
            TextInput::make('sample_url')->label(__('home_content.admin.home_page.finder.sample_url'))->helperText(__('home_content.admin.home_page.finder.sample_help'))->maxLength(LinkTarget::MAX_LENGTH)
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! LinkTarget::isValid(LinkTarget::normalise(trim($value)))) {
                        $fail(__('home_content.admin.home_page.sections.bad_link'));
                    }
                }),
            Repeater::make('needs')->label(__('home_content.admin.home_page.finder.needs'))->schema([
                Select::make('icon')->label(__('home_content.admin.home_page.sections.icon'))->required()->default(HomeFabricFinder::ICONS[0])
                    ->options(collect(HomeFabricFinder::ICONS)->mapWithKeys(static fn (string $icon): array => [$icon => (string) __('home_content.admin.home_page.finder.icons.'.$icon)])->all()),
                TextInput::make('title')->label(__('home_content.admin.home_page.sections.title'))->required()->maxLength(HomeFabricFinder::MAX_NEED_TITLE),
                TextInput::make('text')->label(__('home_content.admin.home_page.sections.item_text'))->maxLength(HomeFabricFinder::MAX_NEED_TEXT),
                Toggle::make('popular')->label(__('home_content.admin.home_page.finder.popular')),
                Repeater::make('picks')->label(__('home_content.admin.home_page.finder.picks'))->helperText(__('home_content.admin.home_page.finder.picks_help'))->schema([
                    Select::make('category_id')->label(__('home_content.admin.home_page.category'))->required()->searchable()
                        ->getSearchResultsUsing(static fn (string $search): array => $categories()->categories($search))
                        ->getOptionLabelUsing(static fn (mixed $value): ?string => $categories()->categories(null, [(string) $value])[(string) $value] ?? null)
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (is_string($value) && $value !== '' && ! Category::query()->where('public_id', $value)->where('status', PublicationStatus::Published)->exists()) {
                                $fail(__('home_content.admin.home_page.finder.category_unpublished'));
                            }
                        }),
                    Select::make('light')->label(__('home_content.admin.home_page.finder.light'))->helperText(__('home_content.admin.home_page.finder.light_help'))->options(LightTransmission::class)
                        ->placeholder(__('home_content.admin.home_page.finder.light_none')),
                    Textarea::make('reason')->label(__('home_content.admin.home_page.finder.reason'))->required()->rows(3)->maxLength(HomeFabricFinder::MAX_REASON)->columnSpanFull(),
                    Repeater::make('facts')->label(__('home_content.admin.home_page.finder.facts'))->helperText(__('home_content.admin.home_page.finder.facts_help'))->schema([
                        TextInput::make('label')->label(__('home_content.admin.home_page.finder.fact_label'))->required()->maxLength(HomeFabricFinder::MAX_FACT_LABEL),
                        TextInput::make('value')->label(__('home_content.admin.home_page.finder.fact_value'))->required()->maxLength(HomeFabricFinder::MAX_FACT_VALUE),
                    ])->columns(2)->defaultItems(0)->maxItems(HomeFabricFinder::MAX_FACTS)->collapsed()->columnSpanFull(),
                ])->columns(2)->defaultItems(1)->minItems(1)->maxItems(HomeFabricFinder::MAX_PICKS)->reorderableWithButtons()->columnSpanFull(),
            ])->columns(2)->defaultItems(HomeFabricFinder::MIN_NEEDS)->minItems(HomeFabricFinder::MIN_NEEDS)->maxItems(HomeFabricFinder::MAX_NEEDS)
                ->itemLabel(static fn (array $state): ?string => is_string($state['title'] ?? null) && $state['title'] !== '' ? $state['title'] : null)
                ->collapsible()->collapsed()->reorderableWithButtons()->columnSpanFull()
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    $popular = count(array_filter(is_array($value) ? $value : [], static fn (mixed $need): bool => is_array($need) && ($need['popular'] ?? false) === true));

                    if ($popular > 1) {
                        $fail(__('home_content.admin.home_page.finder.one_popular'));
                    }
                }),
        ])->columns(1);
    }

    /**
     * The gallery strip (spec 095): words of its own or the gallery page's, the number of photos taken from each group, or the photos
     * picked by hand. The photos themselves are edited in the gallery groups of the gallery page.
     */
    private static function gallery(): Block
    {
        $range = range(HomeSectionBlocks::MIN_GALLERY_PER_GROUP, HomeSectionBlocks::MAX_GALLERY_PER_GROUP);

        return self::block('gallery')->schema([
            self::heading()->helperText(__('home_content.admin.home_page.gallery.title_help')),
            Textarea::make('intro')->label(__('home_content.admin.home_page.gallery.intro'))->helperText(__('home_content.admin.home_page.gallery.intro_help'))->rows(2)->maxLength(HomeSectionBlocks::MAX_INTRO),
            Select::make('per_group')->label(__('home_content.admin.home_page.gallery.per_group'))->default(HomeSectionBlocks::DEFAULT_GALLERY_PER_GROUP)
                ->options(array_map(strval(...), array_combine($range, $range)))->selectablePlaceholder(false),
            Select::make('media_ids')->label(__('home_content.admin.home_page.gallery.photos'))->helperText(__('home_content.admin.home_page.gallery.photos_help'))
                ->multiple()->searchable()->allowHtml()->maxItems(HomeSectionBlocks::MAX_GALLERY_PHOTOS)->columnSpanFull()
                // The field is optional: the lower limit holds only once the editor starts picking.
                ->minItems(static fn (mixed $state): ?int => is_array($state) && $state !== [] ? HomeSectionBlocks::MIN_GALLERY_PHOTOS : null)
                ->options(static fn (): array => self::galleryPhotos())
                // Every photo of the gallery is offered; the select's own limit of 50 would hide the rest.
                ->optionsLimit(static fn (Select $component): int => max(1, count($component->getOptions())))
                ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                    foreach (is_array($value) ? $value : [] as $id) {
                        if (! is_numeric($id) || ! app(GalleryPhotoChoices::class)->accepts((int) $id)) {
                            $fail(__('home_content.admin.home_page.gallery.photo_invalid'));

                            return;
                        }
                    }
                }),
        ])->columns(2);
    }

    /**
     * The gallery photos as select options: a small picture, the group's name and the description. Every text is escaped, the label is HTML.
     *
     * @return array<int, string>
     */
    private static function galleryPhotos(): array
    {
        $options = [];

        foreach (app(GalleryPhotoChoices::class)->photos(app()->getLocale()) as $photo) {
            $text = e($photo['group']).($photo['alt'] === '' ? '' : ' · '.e($photo['alt']));
            $options[$photo['id']] = $photo['thumb'] === null ? $text : '<span class="flex items-center gap-2"><img src="'.e($photo['thumb']).'" alt="" class="size-10 shrink-0 object-cover">'.$text.'</span>';
        }

        return $options;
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

    /** One picture of the library, searched by name. */
    private static function picture(): Select
    {
        return Select::make('media_id')->label(__('content_block_fields.media'))->searchable()
            ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && (! is_numeric($value) || ! app(MediaPicker::class)->accepts((int) $value))) {
                    $fail(__('content_block_fields.media_invalid'));
                }
            });
    }
}
