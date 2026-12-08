<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AppointmentPhoto;
use App\Models\User;
use App\Services\Documents\InstallationSheet;
use App\Services\Services\UnfinishedVisitReport;
use App\Services\Services\VisitPhotoShelf;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * What the team needs on site: which day's work is shown, the way there, what to mount and the pictures taken
 * (docs/06-panels/blueprints/installer-task.md, AK-02 to AK-05). No amount appears anywhere.
 */
final class InstallationTaskDetails
{
    public const string TODAY = 'today';

    public static function dayFilter(): SelectFilter
    {
        return SelectFilter::make('day')->label(__('order_ops.task.view'))->default(self::TODAY)->selectablePlaceholder(false)
            ->options(static fn (): array => [self::TODAY => (string) __('order_ops.task.today'), 'upcoming' => (string) __('order_ops.task.upcoming'), 'all' => (string) __('order_ops.moderation.all')])
            ->query(static function (Builder $query, array $data): Builder {
                $end = CarbonImmutable::now(app(GeneralSettings::class)->timezone)->endOfDay()->utc();

                // Today is only the starting view (the filter default); a filter that was removed shows every visit instead of falling back to it.
                match ($data['value'] ?? 'all') {
                    // Everything up to tonight: today's work and what was never closed before it.
                    self::TODAY => $query->getQuery()->where(static fn ($rows) => $rows->whereNull('scheduled_start_at')->orWhere('scheduled_start_at', '<=', $end)),
                    'upcoming' => $query->getQuery()->where('scheduled_start_at', '>', $end),
                    default => null,
                };

                return $query;
            });
    }

    public static function isOverdue(Appointment $record): bool
    {
        return $record->scheduled_start_at !== null && $record->scheduled_start_at->lt(CarbonImmutable::now(app(GeneralSettings::class)->timezone)->startOfDay()->utc());
    }

    public static function directions(): Action
    {
        return Action::make('directions')->label(__('order_ops.task.directions'))->icon(Heroicon::OutlinedMapPin)->color('gray')
            ->visible(static fn (Appointment $record): bool => self::mayRead($record) && self::address($record) !== '')
            ->url(static fn (Appointment $record): string => str_replace('{address}', rawurlencode(self::address($record)), config()->string('appointments.directions_url')), shouldOpenInNewTab: true);
    }

    public static function details(): Action
    {
        return Action::make('details')->label(__('order_ops.task.details'))->icon(Heroicon::OutlinedClipboardDocumentList)->color('gray')->slideOver()->modalSubmitAction(false)
            ->schema(static fn (Appointment $record): array => [
                TextEntry::make('office_note')->label(__('order_ops.task.note'))->placeholder('—')->visible(static fn (): bool => self::mayRead($record))
                    ->state(static fn (): ?string => $record->note),
                RepeatableEntry::make('items')->label(__('order_ops.task.items'))->contained(false)->columns(3)->placeholder('—')
                    ->state(static fn (): array => $record->order_id === null ? [] : array_map(static fn (array $item): array => [
                        'name' => $item['line_no'].'. '.$item['name'].($item['options'] === [] ? '' : ' · '.implode(', ', $item['options'])),
                        'size' => $item['size'] ?? '—',
                        'quantity' => $item['quantity'],
                    ], app(InstallationSheet::class)->items($record->order_id, app()->getLocale())))
                    ->schema([TextEntry::make('name')->label(__('admin.orders.product')), TextEntry::make('size')->label(__('admin.orders.size')), TextEntry::make('quantity')->label(__('admin.orders.quantity'))]),
                RepeatableEntry::make('pictures')->label(__('admin.task.photos'))->contained(false)->columns(3)->placeholder('—')
                    ->state(static function () use ($record): array {
                        $actor = Auth::user();

                        return array_map(static fn (array $picture): array => ['picture' => $picture['url'], 'phase' => $picture['label']], app(VisitPhotoShelf::class)->addresses($actor instanceof User ? $actor : null, $record));
                    })
                    ->schema([
                        ImageEntry::make('picture')->label(__('admin.task.photo'))->hiddenLabel()->imageHeight(120)->checkFileExistence(false)->url(static fn (?string $state): ?string => $state)->openUrlInNewTab(),
                        TextEntry::make('phase')->label(__('admin.task.phase'))->hiddenLabel(),
                    ]),
            ]);
    }

    public static function removePhoto(): Action
    {
        $may = static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value && self::mayRead($record) && $record->photos()->whereIn('phase', ['before', 'after'])->exists();

        return Action::make('removePhoto')->label(__('order_ops.task.remove_photo'))->icon(Heroicon::OutlinedTrash)->color('gray')->requiresConfirmation()
            ->visible($may)
            ->schema(static fn (Appointment $record): array => [
                Select::make('photo')->label(__('admin.task.photos'))->required()->options($record->photos()->whereIn('phase', ['before', 'after'])->orderBy('id')->get()
                    ->mapWithKeys(static fn (AppointmentPhoto $photo): array => [$photo->id => __('admin.task.'.$photo->phase).' · '.$photo->size_kb.' KB · #'.$photo->id])->all()),
            ])
            ->action(static function (Appointment $record, array $data) use ($may): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $may($record), 403);
                $removed = app(VisitPhotoShelf::class)->remove($record, (int) $data['photo'], $actor);
                $notification = Notification::make()->title(__($removed ? 'order_ops.task.photo_removed' : 'order_ops.task.photo_missing'));
                ($removed ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * The team says why a visit could not be done; the office is told and decides what happens to the appointment.
     */
    public static function couldNotComplete(): Action
    {
        $open = [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value, AppointmentStatus::InProgress->value];
        $may = static fn (Appointment $record): bool => in_array($record->status, $open, true) && $record->kind !== 'showroom_visit' && (bool) Auth::user()?->can('ViewAny:InstallationTask');

        return Action::make('couldNotComplete')->label(__('order_ops.task.could_not'))->icon(Heroicon::OutlinedNoSymbol)->color('warning')
            ->visible($may)
            ->schema([
                Select::make('reason')->label(__('order_ops.task.reason'))->required()->options(static fn (): array => collect(UnfinishedVisitReport::REASONS)->mapWithKeys(static fn (string $reason): array => [$reason => (string) __('order_ops.task.reasons.'.$reason)])->all()),
                Textarea::make('note')->label(__('order_ops.task.what_happened'))->required()->maxLength(500),
            ])
            ->action(static function (Appointment $record, array $data) use ($may): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $may($record), 403);
                app(UnfinishedVisitReport::class)->send($record, (string) $data['reason'], (string) $data['note'], $actor);
                Notification::make()->success()->title(__('order_ops.task.reported'))->send();
            });
    }

    private static function address(Appointment $record): string
    {
        return collect($record->address_snapshot ?? [])->only(['address_line', 'neighbourhood', 'district', 'province'])->filter()->implode(', ');
    }

    private static function mayRead(Appointment $record): bool
    {
        return (bool) Auth::user()?->can('viewPersonalData', $record);
    }
}
