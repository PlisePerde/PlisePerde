<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Rules\TurkishHeading;
use App\Services\Localization\Locales;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * The guide below the tool of a fixed storefront page (spec 101, docs/06-panels/blueprints/admin-store-page-texts.md): its heading and
 * rich text, one tab per active language. State lives under `texts.{locale}.{title|body}` and is saved by `StorePageTexts` from the
 * page's SEO screen.
 */
final class StorePageTextsSection
{
    public static function make(): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing(false) as $locale) {
            $prefix = 'texts.'.$locale->code;
            $tabs[] = Tab::make($locale->name)->schema([
                TextInput::make($prefix.'.title')->label(__('seo_panel.store_texts.title'))->helperText(__('seo_panel.store_texts.title_hint'))->maxLength(160)->rule(new TurkishHeading($locale->code)),
                RichTextField::make($prefix.'.body')->label(__('seo_panel.store_texts.body'))->helperText(__('seo_panel.store_texts.body_hint'))->maxLength(20000),
            ]);
        }

        return Section::make(__('seo_panel.store_texts.section'))
            ->description(__('seo_panel.store_texts.description'))
            ->columnSpanFull()
            ->schema([Tabs::make('store_text_languages')->contained(false)->tabs($tabs)->columnSpanFull()]);
    }
}
