<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Support\WaitingQueue;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\Contact\ContactDesk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * The contact inbox (docs/06-panels/blueprints/admin-contact-messages.md): read a message or a call-back request and mark
 * it handled. The sender's data needs `view_personal_data`.
 */
final class ContactMessageResource extends Resource implements WaitingQueue
{
    #[\Override]
    protected static ?string $model = ContactMessage::class;

    #[\Override]
    protected static ?string $slug = 'contact-message';

    #[\Override]
    protected static ?string $recordTitleAttribute = 'public_id';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    public static function table(Table $table): Table
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return $table
            ->columns([
                TextColumn::make('received_at')->label(__('contact_admin.received'))->dateTime()->sortable(),
                TextColumn::make('kind')->label(__('contact_admin.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('contact_admin.kinds.'.$state)),
                TextColumn::make('topic')->label(__('contact_admin.topic'))->placeholder('—')->searchable(),
                TextColumn::make('name')->label(__('contact_admin.name'))->searchable()->visible($personal),
                TextColumn::make('email')->label(__('contact_admin.email'))->searchable()->placeholder('—')->visible($personal)->toggleable(),
                TextColumn::make('phone')->label(__('contact_admin.phone'))->searchable()->placeholder('—')->visible($personal)->toggleable(),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->color(static fn (string $state): string => $state === ContactMessage::NEW ? 'warning' : 'success')
                    ->formatStateUsing(static fn (string $state): string => (string) __('contact_admin.statuses.'.$state)),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options((array) __('contact_admin.statuses')),
                SelectFilter::make('kind')->label(__('contact_admin.kind'))->options((array) __('contact_admin.kinds')),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $personal = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return $schema->columns(1)->components([
            Section::make(__('contact_admin.title'))->columns(3)->schema([
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('contact_admin.statuses.'.$state)),
                TextEntry::make('kind')->label(__('contact_admin.kind'))->formatStateUsing(static fn (string $state): string => (string) __('contact_admin.kinds.'.$state)),
                TextEntry::make('topic')->label(__('contact_admin.topic'))->placeholder('—'),
                TextEntry::make('received_at')->label(__('contact_admin.received'))->dateTime(),
                TextEntry::make('locale')->label(__('contact_admin.language')),
                TextEntry::make('handled_at')->label(__('contact_admin.handled_at'))->dateTime()->placeholder('—'),
                TextEntry::make('name')->label(__('contact_admin.name'))->visible($personal),
                TextEntry::make('email')->label(__('contact_admin.email'))->placeholder('—')->copyable()->visible($personal),
                TextEntry::make('phone')->label(__('contact_admin.phone'))->placeholder('—')->copyable()->visible($personal),
                TextEntry::make('preferred_time')->label(__('contact_admin.preferred_time'))->placeholder('—')->visible($personal),
                TextEntry::make('message')->label(__('contact_admin.message'))->placeholder('—')->columnSpanFull()->visible($personal),
                TextEntry::make('internal_note')->label(__('contact_admin.note'))->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    /**
     * @return list<Action>
     */
    public static function actions(): array
    {
        return [
            Action::make('markDone')->label(__('contact_admin.mark_done'))
                ->visible(static fn (ContactMessage $record): bool => $record->status === ContactMessage::NEW && (bool) Auth::user()?->can('update', $record))
                ->schema([Textarea::make('note')->label(__('contact_admin.note'))->helperText(__('contact_admin.note_hint'))->rows(3)->maxLength(ContactDesk::NOTE_LENGTH)])
                ->action(static function (ContactMessage $record, array $data): void {
                    $actor = Auth::user();
                    abort_unless($actor instanceof User && $actor->can('update', $record), 403);
                    app(ContactDesk::class)->markDone($record, isset($data['note']) ? (string) $data['note'] : null, $actor);
                }),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.contact_message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('contact_admin.title');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = self::waitingQuery()->count();

        return $open > 0 ? (string) $open : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<ContactMessage>
     */
    public static function waitingQuery(): Builder
    {
        return ContactMessage::query()->where('status', ContactMessage::NEW);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }
}
