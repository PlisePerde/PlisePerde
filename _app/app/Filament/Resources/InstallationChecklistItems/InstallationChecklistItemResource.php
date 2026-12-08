<?php

declare(strict_types=1);

namespace App\Filament\Resources\InstallationChecklistItems;

use App\Enums\ChecklistStage;
use App\Enums\ProductType;
use App\Filament\Resources\InstallationChecklistItems\Pages\CreateInstallationChecklistItem;
use App\Filament\Resources\InstallationChecklistItems\Pages\EditInstallationChecklistItem;
use App\Filament\Resources\InstallationChecklistItems\Pages\ListInstallationChecklistItems;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Filament\Support\AuditedToggleColumn;
use App\Filament\Tables\Columns\MissingLanguagesColumn;
use App\Models\InstallationChecklistItem;
use App\Models\Locale;
use App\Services\Localization\Locales;
use App\Services\Services\InstallationChecklist;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The installation checklist at /admin/installation-checklist-item/ (HZM-39): wording in every active language, mandatory or not,
 * for every product or one product type. Items are switched off, never deleted, so old confirmations keep their snapshot.
 */
final class InstallationChecklistItemResource extends Resource
{
    #[\Override]
    protected static ?string $model = InstallationChecklistItem::class;

    #[\Override]
    protected static ?string $slug = 'installation-checklist-item';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            TranslationTabs::languages(static fn (Locale $locale): array => [
                // Only the default language is required: the crew sees it wherever another language is empty, so an older item with
                // missing translations can still be saved (ADM2-003).
                self::labelField($locale),
                TextInput::make('help_texts.'.$locale->code)->label(__('visit_checklist.help_texts'))->helperText(__('visit_checklist.help_texts_hint'))->maxLength(300)->columnSpanFull(),
            ]),
            FormLayout::card(__('form_layout.cards.general'), [
                Select::make('stage')->label(__('visit_checklist.stage'))->options(ChecklistStage::options())->default(ChecklistStage::Work->value)->required()->selectablePlaceholder(false),
                Select::make('product_type_key')->label(__('admin.appointments.checklist_type'))->placeholder(__('admin.appointments.checklist_all'))
                    ->options(collect([ProductType::MadeToMeasure, ProductType::Standard])->mapWithKeys(static fn (ProductType $type): array => [$type->value => (string) __('admin.appointments.checklist_types.'.$type->value)])->all()),
                TextInput::make('sort_order')->label(__('admin.appointments.checklist_order'))->numeric()->integer()->minValue(0)->maxValue(1000)->default(0),
                CheckboxList::make('visit_kinds')->label(__('order_ops.checklist.visit_kinds'))->helperText(__('order_ops.checklist.visit_kinds_help'))
                    ->options(InstallationChecklist::kindOptions())->required()->default(['installation'])->columns(3)->columnSpanFull()
                    ->formatStateUsing(static fn (mixed $state, ?InstallationChecklistItem $record): array => $record instanceof InstallationChecklistItem ? InstallationChecklist::kindsOf($record->visit_kinds) : ['installation']),
            ]),
            FormLayout::switches(__('form_layout.cards.options'), [
                Toggle::make('is_mandatory')->label(__('admin.appointments.checklist_mandatory'))->default(true),
                Toggle::make('is_active')->label(__('admin.appointments.active'))->default(true),
            ]),
        ]);
    }

    private static function labelField(Locale $locale): TextInput
    {
        $field = TextInput::make('labels.'.$locale->code)->label(__('admin.appointments.checklist_label'))->maxLength(200)->columnSpanFull();

        return $locale->code === app(Locales::class)->default()->code ? $field->required() : $field->helperText(__('visit_checklist.label_fallback_hint'));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label(__('admin.appointments.checklist_label'))
                    ->state(static fn (InstallationChecklistItem $record): string => (string) ($record->translations->firstWhere('locale', app(Locales::class)->default()->code)->label ?? $record->translations->first()->label ?? '—')),
                TextColumn::make('product_type_key')->label(__('admin.appointments.checklist_type'))->placeholder(__('admin.appointments.checklist_all'))
                    ->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.checklist_types.'.$state)),
                TextColumn::make('kinds')->label(__('order_ops.checklist.visit_kinds'))->badge()
                    ->state(static fn (InstallationChecklistItem $record): array => array_values(array_intersect_key(InstallationChecklist::kindOptions(), array_flip(InstallationChecklist::kindsOf($record->visit_kinds))))),
                TextColumn::make('stage')->label(__('visit_checklist.stage'))->formatStateUsing(static fn (string $state): string => ChecklistStage::from($state)->label()),
                MissingLanguagesColumn::make(),
                AuditedToggleColumn::make('is_mandatory', __('admin.appointments.checklist_mandatory'), 'installation', 'checklist_item_toggled'),
                AuditedToggleColumn::make('is_active', __('admin.appointments.active'), 'installation', 'checklist_item_toggled'),
                TextColumn::make('sort_order')->label(__('admin.appointments.checklist_order'))->sortable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('translations'))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.appointments.active')),
                SelectFilter::make('product_type_key')->label(__('admin.appointments.checklist_type'))
                    ->options(collect([ProductType::MadeToMeasure, ProductType::Standard])->mapWithKeys(static fn (ProductType $type): array => [$type->value => (string) __('admin.appointments.checklist_types.'.$type->value)])->all()),
            ])
            ->headerActions([
                Action::make('preview')->label(__('order_ops.checklist.preview'))->color('gray')->slideOver()->modalSubmitAction(false)
                    ->schema([
                        Select::make('type')->label(__('admin.appointments.checklist_type'))->live()->default(ProductType::MadeToMeasure->value)->selectablePlaceholder(false)
                            ->options(collect([ProductType::MadeToMeasure, ProductType::Standard])->mapWithKeys(static fn (ProductType $type): array => [$type->value => (string) __('admin.appointments.checklist_types.'.$type->value)])->all()),
                        Select::make('kind')->label(__('order_ops.checklist.visit_kinds'))->live()->default('installation')->selectablePlaceholder(false)->options(InstallationChecklist::kindOptions()),
                        TextEntry::make('items')->label(__('order_ops.checklist.crew_sees'))->listWithLineBreaks()->bulleted()->placeholder('—')
                            ->state(static fn (Get $get): array => array_map(
                                static fn (array $item): string => ChecklistStage::from($item['stage'])->label().': '.$item['label'].($item['mandatory'] ? ' ('.__('admin.appointments.checklist_mandatory').')' : '').($item['help'] === null ? '' : ' - '.$item['help']),
                                app(InstallationChecklist::class)->forTypes([(string) $get('type')], app(Locales::class)->default()->code, (string) $get('kind')),
                            )),
                    ]),
            ])
            // An item is switched off, never deleted: finished visits keep what was ticked.
            ->description(__('order_ops.checklist.never_deleted'))
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListInstallationChecklistItems::route('/'), 'create' => CreateInstallationChecklistItem::route('/create'), 'edit' => EditInstallationChecklistItem::route('/{record}/edit')];
    }

    public static function getModelLabel(): string
    {
        return __('admin.appointments.checklist_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.appointments.checklist');
    }
}
