<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Filament\Support\RecordMemo;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Content\RelatedLinks\RelatedLink;
use App\Services\Content\RelatedLinks\RelatedLinkCandidates;
use App\Services\Content\RelatedLinks\RelatedLinkSets;
use App\Services\Localization\Locales;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * The related pages of a record, one tab per active language: the mode (automatic, manual, off), the list the site shows right now
 * and up to three manual targets (ADR-0789, spec 091). State lives under `related_links.{locale}.{field}`, is read from the engine
 * when the field hydrates and is never part of the host record's own save: `SavesRelatedLinks` writes it. The source is always the
 * record being edited, never a value from the browser.
 *
 * @see docs/06-panels/blueprints/admin-related-links.md
 */
final class RelatedLinksSection
{
    public const int SLOTS = 3;

    /**
     * @param  bool  $mainOnly  only the default language has a tab (hosts whose texts exist in one language)
     */
    public static function make(bool $mainOnly = false): Section
    {
        $tabs = [];

        foreach (app(Locales::class)->forEditing($mainOnly) as $locale) {
            $tabs[] = Tab::make($locale->name)->schema(self::fields($locale->code));
        }

        return Section::make(__('admin_related_links.section'))
            ->description(__('admin_related_links.hint'))
            ->collapsible()
            ->collapsed()
            ->visible(static fn (?Model $record): bool => config()->boolean('internal_links.enabled') && self::sourceType($record) !== null)
            ->afterHeader([
                Action::make('refreshRelatedLinks')
                    ->label(__('admin_related_links.refresh'))
                    ->color('gray')
                    ->visible(static fn (?Model $record): bool => $record instanceof Model && Gate::allows('update', $record))
                    ->action(static function (?Model $record): void {
                        $type = self::sourceType($record);
                        abort_unless($record instanceof Model && $type !== null && Gate::allows('update', $record), 403);

                        foreach (app(Locales::class)->active() as $locale) {
                            app(RelatedLinkSets::class)->refresh($type, (int) $record->getKey(), $locale->code);
                        }

                        app(RecordMemo::class)->forget($record);
                        Notification::make()->title(__('admin_related_links.refreshed'))->success()->send();
                    }),
            ])
            ->columnSpanFull()
            ->schema([Tabs::make('related_links_languages')->contained(false)->tabs($tabs)->columnSpanFull()]);
    }

    /**
     * The engine's name for the kind of record, or null for a record that has no related links.
     */
    public static function sourceType(?Model $record): ?string
    {
        return match (true) {
            $record instanceof Product => 'product',
            $record instanceof Category => 'category',
            $record instanceof Page => 'page',
            $record instanceof Post => 'post',
            default => null,
        };
    }

    /**
     * What the engine holds for the record in one language, read once per record object however many fields ask.
     *
     * @return array{mode: string, links: list<RelatedLink>}
     */
    private static function state(?Model $record, string $locale): array
    {
        $type = self::sourceType($record);

        if ($type === null || ! $record instanceof Model) {
            return ['mode' => 'auto', 'links' => []];
        }

        $all = app(RecordMemo::class)->remember($record, 'related-links', static fn (): array => app(RelatedLinkSets::class)->forLocales($type, (int) $record->getKey(), array_map(static fn ($language): string => $language->code, iterator_to_array(app(Locales::class)->active(), false))));

        return $all[$locale] ?? ['mode' => 'auto', 'links' => []];
    }

    /**
     * @return list<Component>
     */
    private static function fields(string $locale): array
    {
        $path = static fn (string $field): string => 'related_links.'.$locale.'.'.$field;
        $mode = static fn (Get $get): string => (string) ($get($path('mode')) ?? 'auto');
        $fields = [
            Select::make($path('mode'))
                ->label(__('admin_related_links.mode'))
                ->options(['auto' => __('admin_related_links.mode_auto'), 'manual' => __('admin_related_links.mode_manual'), 'off' => __('admin_related_links.mode_off')])
                ->default('auto')
                ->selectablePlaceholder(false)
                ->live()
                ->dehydrated(false)
                ->afterStateHydrated(static function (Select $component, ?Model $record) use ($locale): void {
                    $component->state(self::state($record, $locale)['mode']);
                }),
            TextEntry::make('related_current_'.$locale)
                ->label(__('admin_related_links.current'))
                ->state(static fn (?Model $record): array => array_map(static fn (RelatedLink $link): string => $link->name.' — '.$link->url, self::state($record, $locale)['links']))
                ->listWithLineBreaks()
                ->placeholder(__('admin_related_links.none')),
        ];

        for ($slot = 1; $slot <= self::SLOTS; $slot++) {
            $fields[] = Select::make($path('slot_'.$slot))
                ->label(__('admin_related_links.slot', ['number' => $slot]))
                ->placeholder(__('admin_related_links.slot_placeholder'))
                ->searchable()
                ->visible(static fn (Get $get): bool => $mode($get) === 'manual')
                ->dehydrated(false)
                ->getSearchResultsUsing(static function (string $search, ?Model $record) use ($locale): array {
                    $type = self::sourceType($record);

                    if ($type === null || ! $record instanceof Model) {
                        return [];
                    }

                    $found = [];

                    foreach (app(RelatedLinkSets::class)->candidates($type, (int) $record->getKey(), $locale, $search) as $candidate) {
                        $found[$candidate['type'].':'.$candidate['id']] = $candidate['label'];
                    }

                    return $found;
                })
                ->getOptionLabelUsing(static function (mixed $value) use ($locale): ?string {
                    $parsed = self::parse((string) $value);

                    return $parsed === null ? null : app(RelatedLinkCandidates::class)->find($parsed[0], $parsed[1], $locale)['name'] ?? null;
                })
                ->afterStateHydrated(static function (Select $component, ?Model $record) use ($locale, $slot): void {
                    $state = self::state($record, $locale);
                    $link = $state['mode'] === 'manual' ? ($state['links'][$slot - 1] ?? null) : null;
                    $component->state($link instanceof RelatedLink ? $link->type.':'.$link->id : null);
                });
        }

        return $fields;
    }

    /**
     * @return array{string, int}|null the kind and the key of a `type:id` option value
     */
    public static function parse(string $value): ?array
    {
        if (preg_match('/^(product|category|page|post):([1-9][0-9]*)$/', $value, $match) !== 1) {
            return null;
        }

        return [$match[1], (int) $match[2]];
    }
}
