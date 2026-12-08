<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomerGroups\RelationManagers;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * The members of a group, read only: membership is changed on the customer (docs/06-panels/blueprints/admin-customer-group.md,
 * U-01). Names and addresses are personal data.
 */
final class MembersRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'members';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.groups.members');
    }

    #[\Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) Auth::user()?->can('view_personal_data') && CustomerResource::canViewAny();
    }

    #[\Override]
    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.group_member.one'))
            ->pluralModelLabel((string) __('model_labels.relation.group_member.many'))
            ->columns([
                TextColumn::make('name')->label(__('panel_columns.order_contact_name'))->searchable(),
                TextColumn::make('email')->label(__('panel_columns.order_contact_email'))->searchable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordUrl(static fn (User $record): ?string => CustomerResource::canView($record) ? CustomerResource::getUrl('view', ['record' => $record]) : null);
    }
}
