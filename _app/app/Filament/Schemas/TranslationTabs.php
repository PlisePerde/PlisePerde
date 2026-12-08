<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Models\Contracts\Translatable;
use App\Models\Locale;
use App\Services\Localization\LanguageCoverage;
use App\Services\Localization\Locales;
use App\Services\Routing\SlugRegistry;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component as Livewire;

/**
 * One tab per active language holding the translated fields (and the slug) of a record (ADR-0008).
 * State lives under translations.{locale}.{field}; the page trait writes it to the translation tables.
 */
final class TranslationTabs
{
    /**
     * @param  Closure(string, string): array<int, Component>  $fields  receives the state path prefix and the code of a locale
     * @param  bool  $requiresMainName  records whose public name and address come only from these tabs (categories, pages, FAQ)
     * @param  list<string>  $mainFields  the fields of the main language that are required when $requiresMainName is set
     */
    public static function make(Closure $fields, bool $withSlug = false, bool $requiresMainName = false, array $mainFields = ['name'], bool $mainOnly = false): Tabs
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing($mainOnly) as $locale) {
            $prefix = 'translations.'.$locale->code;
            $components = $fields($prefix, $locale->code);

            if ($requiresMainName && $locale->code === app(Locales::class)->default()->code) {
                self::requireFields($components, array_map(static fn (string $field): string => $prefix.'.'.$field, $mainFields));
            }

            if ($withSlug) {
                $components[] = TextInput::make($prefix.'.slug')
                    ->label(__('admin.catalog.slug'))
                    ->helperText(__('admin.catalog.slug_hint'))
                    ->maxLength(160)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->rule(static fn (?Model $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($locale, $record): void {
                        $refusal = is_string($value) && $value !== '' ? app(SlugRegistry::class)->refusal($value, $locale->code, $record) : null;

                        if ($refusal !== null) {
                            $fail($refusal);
                        }
                    });
            }

            self::nameLanguage($components, $locale->name);

            $tabs[] = Tab::make($locale->name)
                ->badge(static fn (Livewire $livewire, ?Model $record): int|string|null => self::errorCount($livewire, $prefix) ?? self::coverageLabel($record, $locale->code))
                ->badgeColor(static fn (Livewire $livewire): string => self::errorCount($livewire, $prefix) === null ? 'warning' : 'danger')
                ->schema($components);
        }

        // The tabs always sit in a card, so they draw no second box of their own.
        return Tabs::make('translations')->persistTabInQueryString('translations-tab')->contained(false)->columnSpanFull()->tabs($tabs);
    }

    /**
     * The translated fields in their own card, the one way multilingual content is shown (ADR-0331).
     *
     * @param  Closure(string, string): array<int, Component>  $fields
     * @param  list<string>  $mainFields
     */
    public static function card(Closure $fields, bool $withSlug = false, bool $requiresMainName = false, array $mainFields = ['name'], bool $mainOnly = false): Section
    {
        return Section::make(__('form_layout.translations'))->schema([self::make($fields, $withSlug, $requiresMainName, $mainFields, $mainOnly)])->columns(1)->columnSpanFull();
    }

    /**
     * The same tabbed card for fields that keep their own state paths (`labels.{locale}`, `title.{locale}`).
     *
     * @param  Closure(Locale): array<int, Component>  $fields
     */
    public static function languages(Closure $fields, string|Htmlable|null $heading = null): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->active() as $locale) {
            $components = $fields($locale);
            self::nameLanguage($components, $locale->name);
            $paths = array_values(array_filter(array_map(static fn (Component $component): ?string => $component instanceof Field ? $component->getName() : null, $components)));
            $tabs[] = Tab::make($locale->name)->schema($components)
                ->badge(static fn (Livewire $livewire): ?int => self::errorsOn($livewire, $paths))
                ->badgeColor('danger');
        }

        return Section::make($heading ?? __('form_layout.translations'))->schema([Tabs::make('languages')->contained(false)->columnSpanFull()->tabs($tabs)])->columns(1)->columnSpanFull();
    }

    /**
     * @param  list<string>  $paths  field names of one tab
     */
    private static function errorsOn(Livewire $livewire, array $paths): ?int
    {
        $count = count(array_filter(array_keys($livewire->getErrorBag()->messages()), static fn (int|string $key): bool => array_filter($paths, static fn (string $path): bool => str_ends_with((string) $key, $path)) !== []));

        return $count > 0 ? $count : null;
    }

    /**
     * Each label says its language, so "Name (Deutsch)" cannot be mistaken for the record's own "Name".
     *
     * @param  array<int, Component>  $components
     */
    private static function nameLanguage(array $components, string $language): void
    {
        foreach ($components as $component) {
            if (! $component instanceof Field) {
                continue;
            }

            $label = $component->getLabel();

            if (is_string($label) && $label !== '') {
                $component->label((string) __('form_layout.in_language', ['field' => $label, 'language' => $language]));
            }
        }
    }

    /**
     * The main language fields that give the record its public text are always needed: without them the record is empty and shows as a dash (KAT-37, KAT-01).
     *
     * @param  array<int, Component>  $components
     * @param  list<string>  $paths
     */
    private static function requireFields(array $components, array $paths): void
    {
        foreach ($components as $component) {
            if ($component instanceof Field && in_array($component->getName(), $paths, true)) {
                $component->required();
            }
        }
    }

    /**
     * "Missing" for a language a saved record is not published in, "review" when its source changed since.
     */
    private static function coverageLabel(?Model $record, string $code): ?string
    {
        if (! $record instanceof Translatable || ! $record->exists) {
            return null;
        }

        $record->loadMissing('translations');
        $coverage = app(LanguageCoverage::class)->of($record, [$code]);

        return match (true) {
            $coverage['missing'] !== [] => (string) __('admin_locales.coverage.tab_missing'),
            $coverage['outdated'] !== [] => (string) __('admin_locales.coverage.tab_outdated'),
            default => null,
        };
    }

    /**
     * How many fields of one language tab failed validation, so an error in a language that is not on screen is still visible.
     */
    private static function errorCount(Livewire $livewire, string $prefix): ?int
    {
        $count = count(array_filter(array_keys($livewire->getErrorBag()->messages()), static fn (int|string $key): bool => str_contains((string) $key, $prefix.'.')));

        return $count > 0 ? $count : null;
    }
}
