<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Enums\StaffRole;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\RoleFormPermissions;
use App\Models\Role;
use App\Services\Localization\TurkishText;
use App\Services\Staff\RolePermissionDiff;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Override;

/**
 * Shield's role screen published into the app (the plugin skips its own copy when a `RoleResource` is registered) so that
 * the staff roles show their Turkish names instead of the stored codes ("Süper Yönetici", not "Super Admin").
 */
final class RoleResource extends ShieldRoleResource
{
    /**
     * The guard name is shown but never typed: a wrong value would orphan the role from every login (T2-AFAR-007). The pages set it
     * themselves, so a forged form value changes nothing either.
     */
    #[Override]
    public static function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getFlatComponents(withActions: false, withHidden: true) as $component) {
            if ($component instanceof TextInput && $component->getName() === 'guard_name') {
                $component->disabled()->dehydrated();
            }
        }

        return $schema;
    }

    /**
     * The permission tabs hold a card per resource, so they draw no box of their own around those cards (ADR-0821).
     */
    #[Override]
    public static function getShieldFormComponents(): Component
    {
        $tabs = parent::getShieldFormComponents();

        return $tabs instanceof Tabs ? $tabs->contained(false) : $tabs;
    }

    /**
     * Every resource section starts closed: dozens of open permission lists made the create screen slow and hard to scan.
     *
     * @return list<Section>
     */
    #[Override]
    public static function getResourceEntitiesSchema(): array
    {
        $sections = [];

        // Shield re-cases the record name with its headline helper, which writes 'İYS' as 'İys' and 'KVKK' as 'Kvkk'.
        foreach (parent::getResourceEntitiesSchema() ?? [] as $resource => $section) {
            if ($section instanceof Section && is_string($resource) && is_subclass_of($resource, Resource::class)) {
                // The description is the model class path wrapped in an inline `style` of Shield's own; staff gain nothing from it and the page is 71 attributes lighter.
                $sections[] = $section->heading($resource::getModelLabel())->description()->collapsed();
            }
        }

        return $sections;
    }

    /**
     * The list is drawn without a label; a screen reader would otherwise read the class name of the resource.
     *
     * @param  array<string, mixed>  $entity
     */
    #[Override]
    public static function getCheckBoxListComponentForResource(array $entity): Component
    {
        $list = parent::getCheckBoxListComponentForResource($entity);
        $resource = $entity['resourceFqcn'] ?? null;

        if ($list instanceof CheckboxList && is_string($resource) && is_subclass_of($resource, Resource::class)) {
            $list->label($resource::getModelLabel());
        }

        return $list;
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return parent::table($table)->recordActions([
            EditAction::make(),
            DeleteAction::make()->visible(static fn (Model $record): bool => self::isDeletable($record)),
        ])->toolbarActions([
            DeleteBulkAction::make()->successNotification(null)->action(static function (Collection $records): void {
                $deletable = $records->filter(static fn (Model $record): bool => self::isDeletable($record));
                $deletable->each(static fn (Model $record): ?bool => $record->delete());
                $skipped = $records->count() - $deletable->count();
                $notification = Notification::make()->title(__('order_ops.roles.bulk_result', ['deleted' => $deletable->count(), 'skipped' => $skipped]));
                ($skipped === 0 ? $notification->success() : $notification->warning()->body(__('order_ops.roles.bulk_skipped')))->send();
            }),
        ])->columns([
            TextColumn::make('name')
                ->label((string) __('filament-shield::filament-shield.column.name'))
                ->weight('medium')
                ->formatStateUsing(static fn (string $state): string => self::displayName($state))
                ->searchable(),
            TextColumn::make('permissions_count')
                ->label((string) __('filament-shield::filament-shield.column.permissions'))
                ->badge()
                ->counts('permissions')
                ->color('primary'),
            TextColumn::make('users_count')->label(__('order_ops.roles.users'))->counts(['users' => static fn (Builder $query): Builder => $query->where('users.is_protected', false)])
                ->url(static fn (Role $record): ?string => UserResource::canViewAny() ? UserResource::getUrl('index', ['filters' => ['roles' => ['value' => $record->getKey()]]]) : null),
            TextColumn::make('from_default')->label(__('order_ops.roles.from_default'))->badge()->placeholder('—')
                ->state(static function (Role $record): ?string {
                    $defaults = RolePermissionDiff::defaults((string) $record->name);

                    if ($defaults === null) {
                        return null;
                    }

                    $diff = RolePermissionDiff::between($defaults, RolePermissionDiff::namesOf($record));

                    return $diff === ['added' => [], 'removed' => []] ? (string) __('order_ops.roles.same') : (string) __('order_ops.roles.differs', ['added' => count($diff['added']), 'removed' => count($diff['removed'])]);
                })
                ->tooltip(static function (Role $record): ?string {
                    $defaults = RolePermissionDiff::defaults((string) $record->name);

                    if ($defaults === null) {
                        return null;
                    }

                    $diff = RolePermissionDiff::between($defaults, RolePermissionDiff::namesOf($record));

                    $labels = RoleFormPermissions::labels();

                    return (string) __('order_ops.roles.diff', ['added' => RolePermissionDiff::listed($diff['added'], $labels), 'removed' => RolePermissionDiff::listed($diff['removed'], $labels)]);
                }),
            TextColumn::make('updated_at')
                ->label((string) __('filament-shield::filament-shield.column.updated_at'))
                ->dateTime()
                ->toggleable(isToggledHiddenByDefault: true),
        ]);
    }

    /**
     * The seven staff roles and any role that still has users are never deleted (ROL-01, Role::delete). The super admin passes every
     * policy check, so the screen decides here and offers no delete button that could only end in an error.
     */
    public static function isDeletable(Model $role): bool
    {
        return $role instanceof Role && ! in_array($role->name, StaffRole::names(), true) && ! $role->users()->exists();
    }

    #[Override]
    public static function getRecordTitle(?Model $record): ?string
    {
        return $record instanceof Model ? self::displayName((string) $record->getAttribute('name')) : null;
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    /**
     * Staff roles come with a Turkish label; any other role keeps its headlined name.
     */
    private static function displayName(string $name): string
    {
        return StaffRole::tryFrom($name)?->label() ?? app(TurkishText::class)->title(str_replace(['_', '-'], ' ', $name));
    }
}
