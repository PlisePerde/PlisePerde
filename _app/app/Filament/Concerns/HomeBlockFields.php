<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Schemas\HomeSectionFields;
use App\Filament\Schemas\HomeSliderFields;
use App\Filament\Schemas\RichBlockFields;
use App\Services\Content\HomeBlocks;
use App\Services\Content\TranslatedChoices;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/**
 * The Builder of the home page: one block per type of HomeBlocks::TYPES (ICR-15). Blocks that read live data (campaign, categories,
 * blog, Instagram, contact) only take an optional heading; products take their source.
 */
trait HomeBlockFields
{
    private static function blocksField(string $statePath): Builder
    {
        $title = static fn (): TextInput => TextInput::make('title')->label(__('home_content.admin.home_page.block_title'))->maxLength(120);
        $simple = static fn (string $type, bool $withTitle = true): Block => Block::make($type)->label(__('home_content.admin.home_page.blocks.'.$type))->schema($withTitle ? [$title()] : [])->columns(1);

        return Builder::make($statePath)->label(__('home_content.admin.home_page.content'))->collapsible()->reorderableWithButtons()->blocks([
            HomeSliderFields::block(),
            $simple('campaign', false),
            Block::make('categories')->label(__('home_content.admin.home_page.blocks.categories'))->schema([
                // The cards themselves (name, picture, order) belong to the categories, so the field points there.
                $title()->helperText(__('home_content.admin.home_page.categories_help'))
                    ->hintAction(Action::make('openCategories')->label(__('home_content.admin.home_page.open_categories'))->url(static fn (): string => CategoryResource::getUrl(), shouldOpenInNewTab: true)),
                Select::make('hidden_category_ids')->label(__('home_content.admin.home_page.hidden_categories'))->helperText(__('home_content.admin.home_page.hidden_categories_help'))->multiple()->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->categories($search))
                    ->getOptionLabelsUsing(static fn (array $values): array => app(TranslatedChoices::class)->categories(null, $values)),
                Textarea::make('intro')->label(__('home_content.admin.home_page.categories_intro'))->helperText(__('home_content.admin.home_page.categories_intro_help'))->rows(3)->maxLength(300),
                Select::make('link_page_id')->label(__('home_content.admin.home_page.categories_link_page'))->helperText(__('home_content.admin.home_page.categories_link_page_help'))->searchable()->live()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->pages($search))
                    ->getOptionLabelUsing(static fn (?string $value): ?string => $value === null ? null : (app(TranslatedChoices::class)->pages(null, [$value])[$value] ?? null)),
                TextInput::make('link_label')->label(__('home_content.admin.home_page.categories_link_label'))->helperText(__('home_content.admin.home_page.categories_link_label_help'))->maxLength(60)
                    ->visible(static fn (Get $get): bool => filled($get('link_page_id'))),
            ])->columns(1),
            Block::make('products')->label(__('home_content.admin.home_page.blocks.products'))->schema([
                $title(),
                Textarea::make('intro')->label(__('home_content.admin.home_page.categories_intro'))->helperText(__('home_content.admin.home_page.categories_intro_help'))->rows(3)->maxLength(300)->columnSpanFull(),
                Select::make('source')->label(__('home_content.admin.home_page.product_source'))->required()->live()->default(HomeBlocks::SOURCE_NEWEST)
                    ->options(collect(HomeBlocks::PRODUCT_SOURCES)->mapWithKeys(static fn (string $source): array => [$source => (string) __('home_content.admin.home_page.sources.'.$source)])->all()),
                Select::make('count')->label(__('home_content.admin.home_page.count'))->options(self::numbers(HomeBlocks::MAX_ITEMS))->default(HomeBlocks::DEFAULT_ITEMS),
                Select::make('hidden_category_ids')->label(__('home_content.admin.home_page.hidden_tabs'))->multiple()->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->categories($search))
                    ->getOptionLabelsUsing(static fn (array $values): array => app(TranslatedChoices::class)->categories(null, $values))
                    ->visible(static fn (Get $get): bool => $get('source') === HomeBlocks::SOURCE_CATEGORY_TABS),
                Select::make('link_page_id')->label(__('home_content.admin.home_page.tabs_guide_page'))->helperText(__('home_content.admin.home_page.tabs_guide_page_help'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->pages($search))
                    ->getOptionLabelUsing(static fn (?string $value): ?string => $value === null ? null : (app(TranslatedChoices::class)->pages(null, [$value])[$value] ?? null))
                    ->visible(static fn (Get $get): bool => $get('source') === HomeBlocks::SOURCE_CATEGORY_TABS),
                Select::make('product_ids')->label(__('home_content.admin.home_page.products'))->multiple()->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->products($search))
                    ->getOptionLabelsUsing(static fn (array $values): array => app(TranslatedChoices::class)->products(null, $values))
                    // "Chosen products" with none chosen would show an empty block (BN-04).
                    ->required(static fn (Get $get): bool => $get('source') === HomeBlocks::SOURCE_SELECTED)
                    ->visible(static fn (Get $get): bool => $get('source') === HomeBlocks::SOURCE_SELECTED),
                Select::make('category_id')->label(__('home_content.admin.home_page.category'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => app(TranslatedChoices::class)->categories($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(TranslatedChoices::class)->categories(null, [(string) $value])[(string) $value] ?? null)
                    ->visible(static fn (Get $get): bool => $get('source') === HomeBlocks::SOURCE_CATEGORY),
            ])->columns(2),
            Block::make('blog')->label(__('home_content.admin.home_page.blocks.blog'))->schema([
                // An empty heading shows the blog page's own on the site (spec 093 design.md, "Okuma Rafı").
                $title()->placeholder(__('store.blog.heading')),
                Select::make('count')->label(__('home_content.admin.home_page.count'))->options(self::numbers(HomeBlocks::MAX_BLOG_ITEMS))->default(HomeBlocks::DEFAULT_BLOG_ITEMS),
            ])->columns(2),
            $simple('instagram'),
            Block::make('text')->label(__('home_content.admin.home_page.blocks.text'))->schema([
                $title(),
                Textarea::make('text')->label(__('home_content.admin.home_page.text'))->required()->rows(5),
            ]),
            RichBlockFields::imageText(),
            Block::make('faq')->label(__('home_content.admin.home_page.blocks.faq'))->schema([
                $title(),
                Repeater::make('items')->label(__('admin.pages.items'))->schema([
                    TextInput::make('question')->label(__('admin.pages.question'))->required()->maxLength(500),
                    Textarea::make('answer')->label(__('admin.pages.answer'))->required()->rows(3),
                ])->defaultItems(1),
            ]),
            $simple('contact'),
            ...HomeSectionFields::blocks(),
        ]);
    }

    /**
     * 1..$max as select options.
     *
     * @return array<int, string>
     */
    private static function numbers(int $max): array
    {
        return array_map(strval(...), array_combine(range(1, $max), range(1, $max)));
    }
}
