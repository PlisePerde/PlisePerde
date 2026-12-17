<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Localization\Locales;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

/**
 * The words of the blog index that are not a post (spec 093, docs/06-panels/blueprints/admin-blog-category.md): the introduction, the
 * block that says who writes the guides, the one next step and the guide below the list (ADR-0824), one tab per active language. State lives under `texts.{locale}.{field}`
 * and is saved by `BlogPageTexts` from the Blog SEO screen.
 */
final class BlogPageTextsSection
{
    public static function make(): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing(false) as $locale) {
            $prefix = 'texts.'.$locale->code;
            $tabs[] = Tab::make($locale->name)->schema([
                Textarea::make($prefix.'.intro')->label(__('seo_panel.blog_texts.intro'))->helperText(__('seo_panel.blog_texts.intro_hint'))->maxLength(600)->rows(3),
                TextInput::make($prefix.'.trust_title')->label(__('seo_panel.blog_texts.trust_title'))->maxLength(120),
                Textarea::make($prefix.'.trust_text')->label(__('seo_panel.blog_texts.trust_text'))->helperText(__('seo_panel.blog_texts.trust_hint'))->maxLength(600)->rows(3),
                TextInput::make($prefix.'.cta_title')->label(__('seo_panel.blog_texts.cta_title'))->maxLength(120),
                Textarea::make($prefix.'.cta_text')->label(__('seo_panel.blog_texts.cta_text'))->maxLength(400)->rows(2),
                TextInput::make($prefix.'.cta_label')->label(__('seo_panel.blog_texts.cta_label'))->maxLength(60),
                TextInput::make($prefix.'.cta_url')->label(__('seo_panel.blog_texts.cta_url'))->helperText(__('seo_panel.blog_texts.cta_url_hint'))->maxLength(255)->regex('~^(/[^\s]*|https?://[^\s]+)$~'),
                RichTextField::make($prefix.'.lower_text')->label(__('seo_panel.blog_texts.lower_text'))->helperText(__('seo_panel.blog_texts.lower_text_hint'))->maxLength(20000),
            ]);
        }

        return Section::make(__('seo_panel.blog_texts.section'))
            ->description(__('seo_panel.blog_texts.description'))
            ->columnSpanFull()
            ->schema([Tabs::make('blog_text_languages')->contained(false)->tabs($tabs)->columnSpanFull()]);
    }
}
