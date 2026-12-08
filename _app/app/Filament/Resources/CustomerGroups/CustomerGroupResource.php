<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups;

use App\Filament\Contracts\TranslatedResource;
use App\Filament\Resources\CustomerGroups\Pages\CreateCustomerGroup;
use App\Filament\Resources\CustomerGroups\Pages\EditCustomerGroup;
use App\Filament\Resources\CustomerGroups\Pages\ListCustomerGroups;
use App\Filament\Resources\CustomerGroups\RelationManagers\DiscountsRelationManager;
use App\Filament\Resources\CustomerGroups\RelationManagers\MembersRelationManager;
use App\Filament\Resources\CustomerGroups\RelationManagers\PricesRelationManager;
use App\Filament\Schemas\FormLayout;
use App\Filament\Schemas\TranslationTabs;
use App\Models\CustomerGroup;
use App\Services\Database\CodeKeyNormalizer;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer groups and their dealer discounts (docs/06-panels/blueprints/admin-customer-group.md). The code is the stable
 * reference and cannot change after creation; at most one group is the dealer group (B2B-01, B2B-04).
 */
final class CustomerGroupResource extends Resource implements TranslatedResource
{
    public static function translatedFields(): array
    {
        return ['name'];
    }

    public static function foldedFields(): array
    {
        return [];
    }

    public static function hasSlugs(): bool
    {
        return false;
    }

    /** The position of the members tab among the relation managers below. */
    private const int MEMBERS_TAB = 2;

    #[\Override]
    protected static ?string $model = CustomerGroup::class;

    #[\Override]
    protected static ?string $slug = 'customer-group';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'name';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function form(Schema $schema): Schema
    {
        return FormLayout::single($schema, [
            FormLayout::card(__('form_layout.cards.general'), [
                TextInput::make('code_key')->label(__('admin.groups.code'))->required()->maxLength(64)
                    // The code is fixed once the group exists: a record created before the format rule is saved as it is, and a rule on a disabled field would fail without showing the error.
                    ->regex(static fn (?CustomerGroup $record): ?string => $record instanceof CustomerGroup ? null : CodeKeyNormalizer::PATTERN)
                    ->helperText(__('admin.catalog.code_key_format'))->validationMessages(['regex' => (string) __('admin.catalog.code_key_format')])
                    ->unique(ignoreRecord: true)->disabled(static fn (?CustomerGroup $record): bool => $record instanceof CustomerGroup)->dehydrated(static fn (?CustomerGroup $record): bool => ! $record instanceof CustomerGroup),
                TextInput::make('name')->label(__('admin.groups.name'))->required()->maxLength(100),
            ]),
            FormLayout::switches(__('form_layout.cards.options'), [
                Toggle::make('is_dealer_group')->label(__('admin.groups.dealer'))->live()->rule(static fn (?CustomerGroup $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                    if ($value && DB::table('customer_groups')->where('is_dealer_group', true)->when($record instanceof CustomerGroup, static fn ($query) => $query->where('id', '!=', $record?->id))->exists()) {
                        $fail((string) __('admin.groups.dealer_taken'));
                    }
                }),
                Toggle::make('is_active')->label(__('admin.groups.active'))->default(true)->live(),
                Callout::make(static fn (?CustomerGroup $record): string => (string) __('order_ops.group.affected', ['count' => self::memberCount($record)]))->warning()->columnSpanFull()
                    ->description(__('order_ops.group.affected_help'))
                    ->visible(static fn (?CustomerGroup $record, Get $get): bool => self::closesGroupWithMembers($record, (bool) $get('is_active'), (bool) $get('is_dealer_group'))),
            ]),
            TranslationTabs::card(static fn (string $prefix): array => [
                TextInput::make($prefix.'.name')->label(__('admin.groups.name'))->maxLength(100),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code_key')->label(__('admin.groups.code'))->searchable(),
                TextColumn::make('name')->label(__('admin.groups.name'))->searchable(),
                IconColumn::make('is_dealer_group')->label(__('admin.groups.dealer'))->boolean(),
                TextColumn::make('members_count')->label(__('admin.groups.members'))->numeric()->sortable()
                    ->url(static fn (CustomerGroup $record): ?string => MembersRelationManager::canViewForRecord($record, EditCustomerGroup::class) && self::canEdit($record) ? self::getUrl('edit', ['record' => $record, 'relation' => self::MEMBERS_TAB]) : null),
                IconColumn::make('is_active')->label(__('admin.groups.active'))->boolean(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->withCount('members'))
            ->defaultSort('id')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.groups.active')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [PricesRelationManager::class, DiscountsRelationManager::class, MembersRelationManager::class];
    }

    /**
     * True when the form switches 'active' or 'dealer group' off for a group that has members: they lose their prices and discounts.
     */
    public static function closesGroupWithMembers(?CustomerGroup $record, bool $active, bool $dealer): bool
    {
        return $record instanceof CustomerGroup
            && (($record->is_active && ! $active) || ($record->is_dealer_group && ! $dealer))
            && self::memberCount($record) > 0;
    }

    public static function memberCount(?CustomerGroup $record): int
    {
        return $record instanceof CustomerGroup ? $record->members()->count() : 0;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomerGroups::route('/'),
            'create' => CreateCustomerGroup::route('/create'),
            'edit' => EditCustomerGroup::route('/{record}/edit'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.customer_group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.groups.title');
    }

    /**
     * Saves through the form's own validation message when two staff make a dealer group at once and the unique `dealer_key` refuses the second.
     *
     * @template T
     *
     * @param  Closure(): T  $save
     * @return T
     */
    public static function guardDealerRace(Closure $save): mixed
    {
        try {
            return $save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['data.is_dealer_group' => (string) __('admin.groups.dealer_taken')]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withDealerKey(array $data): array
    {
        $data['dealer_key'] = ($data['is_dealer_group'] ?? false) ? 1 : null;

        return $data;
    }
}
