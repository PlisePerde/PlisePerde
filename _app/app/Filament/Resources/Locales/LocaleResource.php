<?php

declare(strict_types=1);

namespace App\Filament\Resources\Locales;

use App\Actions\Localization\ChangeDefaultLocale;
use App\Actions\Localization\SetLocaleActive;
use App\Exceptions\Localization\LocaleActivationException;
use App\Filament\Resources\Locales\Pages\CreateLocale;
use App\Filament\Resources\Locales\Pages\EditLocale;
use App\Filament\Resources\Locales\Pages\ListLocales;
use App\Filament\Schemas\FormLayout;
use App\Models\Locale;
use App\Models\User;
use App\Services\Localization\LocaleImpact;
use App\Services\Localization\LocaleReadinessReport;
use App\Services\Localization\RegionCode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

/**
 * Languages of the shop at /admin/locale/ (docs/06-panels/blueprints/admin-locale.md). A new language starts switched off
 * and is switched on only through SetLocaleActive once the readiness check is clean (DIL-17).
 */
final class LocaleResource extends Resource
{
    /** locales.code and locales.language_tag column widths. */
    private const int CODE_LENGTH = 10;

    private const int LANGUAGE_TAG_LENGTH = 16;

    private const int NAME_LENGTH = 64;

    private const int SORT_ORDER_MAX = 65535;

    /** Problems listed in the refusal notice; the rest are counted. */
    private const int PROBLEMS_SHOWN = 10;

    #[\Override]
    protected static ?string $model = Locale::class;

    #[\Override]
    protected static ?string $slug = 'locale';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code')->label(__('admin_locales.code'))->helperText(__('admin_locales.code_help'))->required()
                    ->regex('/^[a-z]{2,3}$/')->unique(ignoreRecord: true)->disabledOn('edit')->maxLength(self::CODE_LENGTH),
                TextInput::make('language_tag')->label(__('admin_locales.language_tag'))->helperText(__('admin_locales.language_tag_help'))->required()
                    ->regex('/^[a-z]{2,3}-[A-Z]{2}$/')->unique(ignoreRecord: true)->maxLength(self::LANGUAGE_TAG_LENGTH)->live(onBlur: true)
                                // The region has to exist: search engines ignore a hreflang with an invented one (DE-03).
                    ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                        if (is_string($value) && preg_match('/-([A-Z]{2})$/', $value, $region) === 1 && ! RegionCode::exists($region[1])) {
                            $fail((string) __('order_ops.locale_impact.unknown_region'));
                        }
                    }),
                Checkbox::make('confirm_tag_change')->label(__('order_ops.locale_impact.confirm_tag'))->helperText(__('order_ops.locale_impact.confirm_tag_help'))->accepted()->dehydrated(false)->columnSpanFull()
                    ->visible(static fn (Get $get, ?Locale $record): bool => $record instanceof Locale && $record->is_active && $get('language_tag') !== $record->language_tag)->columnSpanFull(),
                TextInput::make('name')->label(__('admin_locales.name'))->helperText(__('admin_locales.name_help'))->required()->maxLength(self::NAME_LENGTH),
                TextInput::make('sort_order')->label(__('admin_locales.sort_order'))->integer()->minValue(0)->maxValue(self::SORT_ORDER_MAX)->default(0)->required(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')->label(__('admin_locales.sort_order'))->sortable(),
                TextColumn::make('name')->label(__('admin_locales.name')),
                TextColumn::make('code')->label(__('admin_locales.code')),
                TextColumn::make('language_tag')->label(__('admin_locales.language_tag')),
                IconColumn::make('is_default')->label(__('admin_locales.default'))->boolean(),
                IconColumn::make('is_active')->label(__('admin_locales.active'))->boolean(),
                TextColumn::make('missing')->label(__('order_ops.readiness.missing'))->placeholder('—')
                    ->state(static fn (Locale $record): ?string => $record->is_active ? null : (string) app(LocaleReadinessReport::class)->count($record->code)),
            ])
            ->defaultSort('sort_order')
            ->recordActions([self::readinessAction(), self::activateAction(), self::makeDefaultAction(), self::deactivateAction(), EditAction::make()]);
    }

    /**
     * Everything that still keeps a language off, readable before anyone tries to switch it on.
     */
    private static function readinessAction(): Action
    {
        return Action::make('readiness')
            ->label(__('order_ops.readiness.action'))
            ->color('gray')
            ->modalSubmitAction(false)
            ->visible(static fn (Locale $record): bool => ! $record->is_active && self::canEdit($record))
            ->schema(static function (Locale $record): array {
                $report = app(LocaleReadinessReport::class)->of($record->code);

                return array_map(static fn (string $category, array $lines): TextEntry => TextEntry::make($category)
                    ->label((string) __('order_ops.readiness.categories.'.$category, ['count' => count($lines)]))
                    ->state($lines)->listWithLineBreaks()->placeholder(__('order_ops.readiness.nothing')), array_keys($report), array_values($report));
            });
    }

    private static function activateAction(): Action
    {
        return Action::make('activate')
            ->label(__('admin_locales.activate'))
            ->icon(Heroicon::OutlinedPlay)
            ->visible(static fn (Locale $record): bool => ! $record->is_active && self::canEdit($record))
            ->requiresConfirmation()
            ->modalDescription(__('admin_locales.activate_confirm'))
            ->action(static fn (Locale $record) => self::switch($record, true));
    }

    /**
     * The default language is served without an address prefix, so every store address moves with it: a confirmation that
     * says so, and an audit record of the old and the new default.
     */
    private static function makeDefaultAction(): Action
    {
        return Action::make('makeDefault')
            ->label(__('admin_locales.make_default'))
            ->icon(Heroicon::OutlinedStar)
            ->color('warning')
            ->visible(static fn (Locale $record): bool => $record->is_active && ! $record->is_default && self::canEdit($record))
            ->requiresConfirmation()
            ->modalHeading(static fn (Locale $record): string => __('admin_locales.make_default_heading', ['name' => $record->name]))
            ->modalDescription(static fn (Locale $record): string => __('admin_locales.make_default_confirm', ['name' => $record->name]).' '.app(LocaleImpact::class)->sentence($record->code))
            ->action(static function (Locale $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                app(ChangeDefaultLocale::class)->handle($record, $actor);
                Notification::make()->success()->title(__('admin_locales.made_default'))->body(__('admin_locales.made_default_body'))->send();
            });
    }

    private static function deactivateAction(): Action
    {
        return Action::make('deactivate')
            ->label(__('admin_locales.deactivate'))
            ->icon(Heroicon::OutlinedPause)
            ->color('danger')
            ->visible(static fn (Locale $record): bool => $record->is_active && ! $record->is_default && self::canEdit($record))
            ->requiresConfirmation()
            ->modalDescription(static fn (Locale $record): string => __('admin_locales.deactivate_confirm').' '.app(LocaleImpact::class)->sentence($record->code))
            ->action(static fn (Locale $record) => self::switch($record, false));
    }

    private static function switch(Locale $record, bool $active): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('update', $record), 403);

        try {
            app(SetLocaleActive::class)->handle($record, $active, $actor);
        } catch (LocaleActivationException $exception) {
            $shown = array_slice($exception->problems, 0, self::PROBLEMS_SHOWN);
            $rest = count($exception->problems) - count($shown);

            Notification::make()->danger()->persistent()
                ->title(__('admin_locales.refused.'.$exception->reason))
                ->body(implode('<br>', array_map(e(...), $rest > 0 ? [...$shown, (string) __('admin_locales.more_problems', ['count' => $rest])] : $shown)))
                ->send();

            return;
        }

        Notification::make()->success()->title(__($active ? 'admin_locales.activated' : 'admin_locales.deactivated'))->send();
    }

    public static function getPages(): array
    {
        return ['index' => ListLocales::route('/'), 'create' => CreateLocale::route('/create'), 'edit' => EditLocale::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.locale');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin_locales.plural');
    }
}
