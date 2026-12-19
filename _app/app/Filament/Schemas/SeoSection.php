<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\Support\RecordMemo;
use App\Models\Product;
use App\Rules\JsonLdFragment;
use App\Rules\TurkishHeading;
use App\Services\Localization\Locales;
use App\Services\Media\MediaPicker;
use App\Services\Routing\ContentUrl;
use App\Services\Seo\ContentLimits;
use App\Services\Seo\FocusKeywordAnalyzer;
use App\Services\Seo\InboundLinks;
use App\Services\Seo\Panel\SeoFieldAdvice;
use App\Services\Seo\RouteAlternates;
use App\Services\Seo\RouteSeoDefaults;
use App\Services\Seo\SchemaOverrideParser;
use App\Services\Seo\SeoContentText;
use App\Services\Seo\SeoMetadataStore;
use App\Services\Seo\SeoMetaResolver;
use App\Services\Seo\SerpTitleWidth;
use App\Services\Seo\TitleSeparator;
use App\Settings\GeneralSettings;
use App\ValueObjects\SeoTarget;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\TextSize;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The SEO field group every content editor embeds (title, description, SERP preview, focus keyword, robots, share and
 * discovery switches), one tab per active language. State lives under `seo.{locale}.{field}`, is read from `seo_metadata`
 * when the field hydrates and is never part of the host record's own save: `SavesSeoMetadata` writes it (SEO-01, SEO-02).
 *
 * @see docs/06-panels/blueprints/seo-metadata.md
 */
final class SeoSection
{
    /** @var list<string> the focus keyword checks that can be answered for a fixed page */
    private const array ROUTE_CHECKS = ['in_title', 'in_description', 'unique_keyword'];

    /**
     * @param  string|null  $routeKey  one of `SeoTarget::ROUTES` for fixed pages (home, blog index); null for a content record
     */
    public static function make(?string $routeKey = null, bool $mainOnly = false): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing($mainOnly) as $locale) {
            $tabs[] = Tab::make($locale->name)->schema(self::fields($locale->code, $routeKey));
        }

        return Section::make(__('seo_panel.section'))
            ->collapsible()
            ->collapsed()
            ->visible(static fn (?Model $record): bool => $routeKey !== null || $record instanceof Model)
            ->columnSpanFull()
            ->schema([Tabs::make('seo_languages')->contained(false)->tabs($tabs)->columnSpanFull()]);
    }

    /**
     * The questions the page shows under its text, one tab per active language. They are part of what the visitor reads, so they
     * have a card of their own beside the content, not a place inside the SEO group; the markup (FAQPage) is written from the same
     * list. The state is `seo.{locale}.faq` and is saved with the rest of the SEO rows by `SavesSeoMetadata`, or by the fixed
     * page's own save when `$routeKey` names one (the home page's questions, spec 097).
     *
     * @param  string|null  $routeKey  one of `SeoTarget::ROUTES` for a fixed page; null for a content record
     */
    public static function faqSection(bool $mainOnly = false, ?string $routeKey = null): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing($mainOnly) as $locale) {
            $tabs[] = Tab::make($locale->name)->schema([
                self::hydrated(Repeater::make('seo.'.$locale->code.'.faq')->hiddenLabel()->helperText(__('seo_panel.faq_hint'))->addActionLabel(__('seo_panel.faq_add'))->defaultItems(0)->maxItems(SeoMetadataStore::MAX_QUESTIONS)->columnSpanFull()->schema([
                    TextInput::make('question')->label(__('seo_panel.faq_question'))->required()->maxLength(SeoMetadataStore::MAX_QUESTION_LENGTH),
                    Textarea::make('answer')->label(__('seo_panel.faq_answer'))->required()->rows(3)->maxLength(SeoMetadataStore::MAX_ANSWER_LENGTH),
                ]), $locale->code, 'faq', $routeKey),
            ]);
        }

        return Section::make(__('seo_panel.faq'))
            ->visible(static fn (?Model $record): bool => $routeKey !== null || $record instanceof Model)
            ->columnSpanFull()
            ->schema([Tabs::make('faq_languages')->contained(false)->tabs($tabs)->columnSpanFull()]);
    }

    /**
     * @return array{title: string, description: ?string, slug: null, body: string, alts: list<string>}
     */
    private static function routeTexts(string $routeKey, string $locale): array
    {
        $default = app(RouteSeoDefaults::class)->for($routeKey, $locale);

        return ['title' => $default['title'], 'description' => $default['description'], 'slug' => null, 'body' => '', 'alts' => []];
    }

    /**
     * @return list<Component>
     */
    private static function fields(string $locale, ?string $routeKey): array
    {
        $path = static fn (string $field): string => 'seo.'.$locale.'.'.$field;
        $pageType = static fn (?Model $record): string => $record instanceof Model || $routeKey === null
            ? self::target($record, $routeKey)->pageType
            : app(RouteSeoDefaults::class)->for($routeKey, $locale)['page_type'];
        // Many entries of the section read these, some only to decide whether they show; the database is asked once per record object.
        $texts = static fn (?Model $record): array => $record instanceof Model
            ? app(RecordMemo::class)->remember($record, 'seo-text.'.$locale, static fn (): array => app(SeoContentText::class)->for($record, $locale))
            : self::routeTexts((string) $routeKey, $locale);

        return [
            self::hydrated(TextInput::make($path('meta_title'))->label(__('seo_panel.meta_title'))->helperText(__('seo_panel.meta_title_hint'))->maxLength(255)->live(debounce: 800)
                // A Turkish title starts every word with a capital (TRK-07, ADR-0849).
                ->rule(new TurkishHeading($locale))
                // The brand at the end of a title follows the pipe, as every generated title does (ADR-0848).
                ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail) use ($locale): void {
                    if (TitleSeparator::brandAfterOther((string) $value, app(GeneralSettings::class)->brand_name, $locale)) {
                        $fail((string) __('seo_panel.title_separator', ['brand' => app(GeneralSettings::class)->brand_name]));
                    }
                })
                ->hint(static fn (Get $get): string => app(SeoFieldAdvice::class)->titleHint((string) $get('seo.'.$locale.'.meta_title'), $locale))
                ->hintColor(static fn (Get $get): string => app(SerpTitleWidth::class)->fits((string) $get('seo.'.$locale.'.meta_title')) ? 'success' : 'warning')
                ->belowContent(static fn (Get $get, ?Model $record): ?string => match (true) {
                    ! $record instanceof Model && $routeKey === null => null,
                    app(SeoFieldAdvice::class)->titleTaken((string) $get('seo.'.$locale.'.meta_title'), $locale, self::target($record, $routeKey)) => (string) __('seo_panel.title_taken'),
                    app(SeoFieldAdvice::class)->repeatsHeading(self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['title'], $texts($record)['title'], $locale) => (string) __('seo_panel.title_repeats_heading'),
                    default => null,
                }), $locale, 'meta_title', $routeKey),
            self::hydrated(Textarea::make($path('meta_description'))->label(__('seo_panel.meta_description'))->helperText(__('seo_panel.meta_description_hint', ['min' => FocusKeywordAnalyzer::DESCRIPTION_MIN, 'max' => FocusKeywordAnalyzer::DESCRIPTION_MAX]))->rows(2)->maxLength(320)->live(debounce: 800)
                ->hint(static fn (Get $get): string => app(SeoFieldAdvice::class)->descriptionHint((string) $get('seo.'.$locale.'.meta_description')))
                ->hintColor(static fn (Get $get): string => app(SeoFieldAdvice::class)->descriptionColor((string) $get('seo.'.$locale.'.meta_description'))), $locale, 'meta_description', $routeKey),
            Section::make(__('seo_panel.serp'))->contained(false)->schema([
                TextEntry::make('serp_url_'.$locale)->label(__('seo_panel.serp'))->hiddenLabel()->size(TextSize::ExtraSmall)->color('gray')
                    ->state(static fn (Get $get, ?Model $record): string => self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['url']),
                TextEntry::make('serp_title_'.$locale)->label(__('seo_panel.serp'))->hiddenLabel()->size(TextSize::Large)->color('primary')
                    ->state(static fn (Get $get, ?Model $record): string => self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['title']),
                TextEntry::make('serp_description_'.$locale)->label(__('seo_panel.serp'))->hiddenLabel()->color('gray')
                    ->state(static fn (Get $get, ?Model $record): ?string => self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['description'])
                    ->visible(static fn (Get $get, ?Model $record): bool => self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['description'] !== null),
                TextEntry::make('serp_product_'.$locale)->label(__('seo_panel.serp'))->hiddenLabel()->size(TextSize::ExtraSmall)
                    ->state(static fn (?Model $record): ?string => $record instanceof Product ? app(SeoFieldAdvice::class)->productLine($record, $locale) : null)
                    ->visible(static fn (?Model $record): bool => $record instanceof Product),
                TextEntry::make('serp_mobile_'.$locale)->label(__('seo_panel.serp_mobile'))->size(TextSize::ExtraSmall)->color('gray')
                    ->state(static fn (Get $get, ?Model $record): ?string => app(SeoFieldAdvice::class)->mobileDescription(self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['description']))
                    ->visible(static fn (Get $get, ?Model $record): bool => self::serp($get, $record, $locale, $routeKey, $pageType, $texts)['description'] !== null),
            ]),
            self::hydrated(TextInput::make($path('focus_keyword'))->label(__('seo_panel.focus_keyword'))->maxLength(100)->live(onBlur: true), $locale, 'focus_keyword', $routeKey),
            Section::make(__('seo_panel.limits_heading'))->contained(false)
                ->visible(static fn (Get $get, ?Model $record): bool => self::limitWarnings($record, $locale, $pageType, $texts) !== [])
                ->schema([
                    TextEntry::make('limits_'.$locale)->label(__('seo_panel.limits_heading'))->hiddenLabel()->color('warning')->listWithLineBreaks()
                        ->state(static fn (?Model $record): array => self::limitWarnings($record, $locale, $pageType, $texts)),
                ]),
            Section::make(__('seo_panel.analysis'))->contained(false)
                ->visible(static fn (Get $get, ?Model $record): bool => self::checks($get, $record, $locale, $routeKey, $pageType, $texts) !== [])
                ->schema([
                    RepeatableEntry::make('analysis_'.$locale)->label(__('seo_panel.analysis'))->hiddenLabel()
                        ->state(static fn (Get $get, ?Model $record): array => array_map(
                            static fn (string $check, bool $passed): array => ['label' => (string) __('seo_panel.checks.'.$check), 'passed' => $passed],
                            array_keys($checks = self::checks($get, $record, $locale, $routeKey, $pageType, $texts)),
                            $checks,
                        ))
                        ->table([TableColumn::make(__('seo_panel.analysis')), TableColumn::make(__('seo_checks.result'))])
                        ->schema([
                            TextEntry::make('label')->label(__('seo_panel.analysis')),
                            TextEntry::make('passed')->label(__('seo_checks.result'))->badge()->formatStateUsing(static fn (bool $state): string => (string) __($state ? 'seo_checks.passed' : 'seo_checks.failed'))->color(static fn (bool $state): string => $state ? 'success' : 'danger'),
                        ]),
                ]),
            Section::make(__('seo_panel.advanced'))->contained(false)->collapsible()->collapsed()->columns(['default' => 1, 'md' => 2])->schema([
                self::hydrated(TextInput::make($path('canonical_override'))->label(__('seo_panel.canonical_override'))->helperText(__('seo_panel.canonical_hint'))->url()->maxLength(2048)->columnSpanFull(), $locale, 'canonical_override', $routeKey),
                self::hydrated(Toggle::make($path('robots_index'))->label(__('seo_panel.robots_index'))->live(), $locale, 'robots_index', $routeKey),
                // Closing a fixed page (the home page above all) takes it out of search results, so it needs an explicit yes.
                ...($routeKey === null ? [] : [Checkbox::make($path('noindex_confirmed'))->label(__('queue_hints.noindex_confirm'))->accepted()->dehydrated(false)->columnSpanFull()
                    ->visible(static fn (Get $get): bool => $get('seo.'.$locale.'.robots_index') === false
                        && app(SeoMetaResolver::class)->row(SeoTarget::route($routeKey), $locale)?->getAttribute('robots_index') !== false)]),
                self::hydrated(Toggle::make($path('robots_follow'))->label(__('seo_panel.robots_follow')), $locale, 'robots_follow', $routeKey),
                self::hydrated(Toggle::make($path('robots_nosnippet'))->label(__('seo_panel.robots_nosnippet'))->live()
                    ->belowContent(static fn (Get $get, ?Model $record): ?string => $record instanceof Product && (bool) $get('seo.'.$locale.'.robots_nosnippet') ? (string) __('seo_panel.snippet_warning') : null), $locale, 'robots_nosnippet', $routeKey),
                self::hydrated(Toggle::make($path('robots_noarchive'))->label(__('seo_panel.robots_noarchive')), $locale, 'robots_noarchive', $routeKey),
                self::hydrated(TextInput::make($path('robots_max_snippet'))->label(__('seo_panel.robots_max_snippet'))->numeric()->minValue(-1)->maxValue(1000)->live(onBlur: true)
                    ->belowContent(static fn (Get $get, ?Model $record): ?string => $record instanceof Product && is_numeric($max = $get('seo.'.$locale.'.robots_max_snippet')) && (int) $max === 0 ? (string) __('seo_panel.snippet_warning') : null), $locale, 'robots_max_snippet', $routeKey),
                self::hydrated(Select::make($path('twitter_card'))->label(__('seo_panel.twitter_card'))->options((array) __('seo_panel.twitter_cards'))->placeholder('—'), $locale, 'twitter_card', $routeKey),
                self::hydrated(Select::make($path('og_media_id'))->label(__('seo_extra.og_media'))->helperText(__('seo_extra.og_media_hint'))->placeholder('—')->searchable()->columnSpanFull()->live()
                    ->belowContent(static fn (Get $get): ?string => app(SeoFieldAdvice::class)->shareImageTooSmall($get('seo.'.$locale.'.og_media_id')) ? (string) __('seo_panel.share_image_small') : null)
                    ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value)), $locale, 'og_media_id', $routeKey),
                self::hydrated(TextInput::make($path('og_title'))->label(__('seo_panel.og_title'))->maxLength(255), $locale, 'og_title', $routeKey),
                self::hydrated(TextInput::make($path('og_description'))->label(__('seo_panel.og_description'))->maxLength(320), $locale, 'og_description', $routeKey),
                self::hydrated(TextInput::make($path('twitter_title'))->label(__('seo_panel.twitter_title'))->helperText(__('seo_panel.twitter_hint'))->maxLength(255), $locale, 'twitter_title', $routeKey),
                self::hydrated(TextInput::make($path('twitter_description'))->label(__('seo_panel.twitter_description'))->maxLength(320), $locale, 'twitter_description', $routeKey),
                self::hydrated(Select::make($path('twitter_media_id'))->label(__('seo_panel.twitter_media'))->placeholder('—')->searchable()->columnSpanFull()
                    ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value)), $locale, 'twitter_media_id', $routeKey),
                self::hydrated(Textarea::make($path('schema_override'))->label(__('seo_extra.schema_override'))->helperText(__('seo_extra.schema_override_hint'))->rows(8)->columnSpanFull()
                    ->rules([app(JsonLdFragment::class)]), $locale, 'schema_override', $routeKey),
                // A noindex page is never listed in the sitemap, so the switch has nothing to decide (§3.1).
                self::hydrated(Toggle::make($path('include_in_sitemap'))->label(__('seo_panel.include_in_sitemap'))
                    ->disabled(static fn (Get $get): bool => $get('seo.'.$locale.'.robots_index') === false), $locale, 'include_in_sitemap', $routeKey),
                self::hydrated(Toggle::make($path('markdown_mirror_enabled'))->label(__('seo_panel.markdown_mirror_enabled'))->live()
                    ->belowContent(static fn (Get $get): ?string => $get('seo.'.$locale.'.robots_index') === false && (bool) $get('seo.'.$locale.'.markdown_mirror_enabled') ? (string) __('seo_panel.noindex_mirror_warning') : null), $locale, 'markdown_mirror_enabled', $routeKey),
                self::hydrated(Toggle::make($path('include_in_llms_txt'))->label(__('seo_panel.include_in_llms_txt')), $locale, 'include_in_llms_txt', $routeKey),
            ]),
        ];
    }

    /**
     * @param  \Closure(?Model): string  $pageType
     * @param  \Closure(?Model): array{title: string, description: ?string, slug: ?string, body: string, alts: list<string>}  $texts
     * @return array{title: string, description: ?string, url: string}
     */
    private static function serp(Get $get, ?Model $record, string $locale, ?string $routeKey, \Closure $pageType, \Closure $texts): array
    {
        if (! $record instanceof Model && $routeKey === null) {
            return ['title' => '', 'description' => null, 'url' => ''];
        }

        $text = $texts($record);
        $shown = app(SeoMetaResolver::class)->text((string) $get('seo.'.$locale.'.meta_title'), (string) $get('seo.'.$locale.'.meta_description'), $text['title'], $text['description'], $pageType($record), $locale);

        return ['title' => $shown['title'], 'description' => $shown['description'], 'url' => self::breadcrumb(self::displayUrl($text['slug'], $locale, $routeKey))];
    }

    /**
     * @param  \Closure(?Model): string  $pageType
     * @param  \Closure(?Model): array{title: string, description: ?string, slug: ?string, body: string, alts: list<string>}  $texts
     * @return array<string, bool> check key => passed
     */
    private static function checks(Get $get, ?Model $record, string $locale, ?string $routeKey, \Closure $pageType, \Closure $texts): array
    {
        if (! $record instanceof Model && $routeKey === null) {
            return [];
        }

        $text = $texts($record);
        $shown = app(SeoMetaResolver::class)->text((string) $get('seo.'.$locale.'.meta_title'), (string) $get('seo.'.$locale.'.meta_description'), $text['title'], $text['description'], $pageType($record), $locale);
        $keyword = (string) $get('seo.'.$locale.'.focus_keyword');
        $own = self::target($record, $routeKey);
        $used = app(SeoFieldAdvice::class)->keywordTaken($keyword, $locale, $own);

        $inbound = $record instanceof Model ? app(RecordMemo::class)->remember($record, 'seo-inbound', static fn (): array => app(InboundLinks::class)->countInLocales($record, app(Locales::class)->active()->map(static fn ($language): string => $language->code)->values()->all()))[$locale] ?? 0 : 1;

        $checks = app(FocusKeywordAnalyzer::class)->analyze($keyword, $locale, $shown['title'], $shown['description'], $text['slug'], $text['title'], $text['body'], $text['alts'], $pageType($record), $used, $inbound);

        // A fixed page hands over no body, address or pictures, so the checks that need them would always fail.
        return $record instanceof Model ? $checks : array_intersect_key($checks, array_flip(self::ROUTE_CHECKS));
    }

    /**
     * What the content limits of the settings say about this page now (thin text, HTML over its budget); advice only, the page stays indexable.
     *
     * @param  \Closure(?Model): string  $pageType
     * @param  \Closure(?Model): array{title: string, description: ?string, slug: ?string, body: string, alts: list<string>}  $texts
     * @return list<string>
     */
    private static function limitWarnings(?Model $record, string $locale, \Closure $pageType, \Closure $texts): array
    {
        if (! $record instanceof Model || ! $record->exists) {
            return [];
        }

        $type = $pageType($record);
        $limits = app(ContentLimits::class);
        $bytes = $limits->htmlBytes($record, $locale);
        $words = ContentLimits::wordCount($texts($record)['body']);

        return array_map(static fn (string $problem): string => (string) __('seo_panel.limits.'.$problem, [
            'words' => $words, 'floor' => $limits->floor($type), 'size' => (int) ceil($bytes / 1024), 'budget' => intdiv($limits->budgetBytes($type), 1024),
        ]), $limits->problems($type, $texts($record)['body'], $bytes));
    }

    /**
     * Fills the field from its `seo_metadata` row (or the untouched default) and keeps it out of the host record's data.
     */
    private static function hydrated(Component $field, string $locale, string $name, ?string $routeKey): Component
    {
        $fill = static function (Component $component) use ($locale, $name, $routeKey): void {
            $record = $component->getRecord();
            $record = $record instanceof Model ? $record : null;

            if (! $record instanceof Model && $routeKey === null) {
                return;
            }

            $row = app(SeoMetaResolver::class)->row(self::target($record, $routeKey), $locale);
            $value = $row?->getAttribute($name) ?? SeoMetadataStore::DEFAULTS[$name];
            $component->state(match ($name) {
                'schema_override' => app(SchemaOverrideParser::class)->toText(is_array($value) ? $value : null),
                // Repeater rows are keyed items.
                'faq' => collect(is_array($value) ? $value : [])->mapWithKeys(static fn (mixed $item): array => [(string) Str::uuid() => $item])->all(),
                default => $value,
            });
        };

        return $field->dehydrated(false)->afterStateHydrated($fill);
    }

    private static function target(?Model $record, ?string $routeKey): SeoTarget
    {
        return $record instanceof Model ? SeoTarget::of($record) : SeoTarget::route((string) $routeKey);
    }

    private static function displayUrl(?string $slug, string $locale, ?string $routeKey): string
    {
        $urls = app(ContentUrl::class);

        if (str_starts_with((string) $routeKey, SeoTarget::STORE_PAGE_PREFIX)) {
            return app(RouteAlternates::class)->canonical(substr((string) $routeKey, strlen(SeoTarget::STORE_PAGE_PREFIX)), $locale);
        }

        return $routeKey === SeoTarget::ROUTE_HOME || $slug === null ? $urls->absolute('', $locale) : $urls->absolute($slug, $locale);
    }

    /**
     * The address as a search result writes it: the host followed by the path parts.
     */
    private static function breadcrumb(string $url): string
    {
        $parts = array_filter(explode('/', (string) parse_url($url, PHP_URL_PATH)), static fn (string $part): bool => $part !== '');

        return implode(' › ', [(string) parse_url($url, PHP_URL_HOST), ...$parts]);
    }
}
