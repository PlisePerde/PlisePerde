<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AppointmentStatus;
use App\Enums\StaffRole;
use App\Exceptions\Identity\OtpThrottledException;
use App\Exceptions\Messaging\OtpDeliveryException;
use App\Exceptions\Services\AppointmentException;
use App\Exceptions\Services\MeasurementException;
use App\Filament\Schemas\MeasuredSizeFields;
use App\Filament\Schemas\VisitCompletionFields;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Documents\InstallationSheet;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Measurement\MeasurementRecording;
use App\Services\Security\RateLimits;
use App\Services\Services\AppointmentPhotos;
use App\Services\Services\CompletionRules;
use App\Services\Services\InstallationCompletion;
use App\Settings\GeneralSettings;
use App\Settings\SecuritySettings;
use App\Settings\ServiceSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The installation team's task screen at /admin/installation-task/ (docs/06-panels/blueprints/installer-task.md, HZM-36..HZM-45).
 * An installer sees only the visits of the teams they belong to; staff with the page permission but without the installer role see
 * all. Records are resolved through this scoped query, so another team's visit cannot be reached even with a forged action call.
 * No amount, payment or invoice data is shown (HZM-37).
 */
final class InstallationTask extends Page implements HasTable
{
    use InteractsWithTable;

    private const string PHOTO_UPLOAD_DIRECTORY = 'appointments/tmp';

    private const string NOTHING_KEPT = 'nothing_kept';

    #[\Override]
    protected static ?string $slug = 'installation-task';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    #[\Override]
    protected string $view = 'filament.pages.installation-task';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:InstallationTask');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.task.title');
    }

    public function getTitle(): string
    {
        return __('admin.task.title');
    }

    public function table(Table $table): Table
    {
        $zone = app(GeneralSettings::class)->timezone;
        $seesContact = static fn (): bool => Auth::user()?->can('view_personal_data') || Auth::user()?->can('view_assigned_personal_data');
        $allowed = static fn (Appointment $record): bool => (bool) Auth::user()?->can('viewPersonalData', $record);
        $mine = static fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value, AppointmentStatus::InProgress->value, AppointmentStatus::Disputed->value], true);

        return $table
            // The photo counts of the whole list come with the list query, not with two queries per row.
            ->query(fn (): Builder => $this->scoped()->with('team')->withCount([
                'photos as before_photos_count' => static fn (Builder $photos): Builder => $photos->whereIn('appointment_photos.phase', ['before']),
                'photos as after_photos_count' => static fn (Builder $photos): Builder => $photos->whereIn('appointment_photos.phase', ['after']),
            ]))
            ->columns([
                TextColumn::make('scheduled_start_at')->label(__('admin.appointments.scheduled'))->dateTime(timezone: $zone)->placeholder('—')->sortable()
                    ->color(static fn (Appointment $record): ?string => InstallationTaskDetails::isOverdue($record) ? 'danger' : null)
                    ->description(static fn (Appointment $record): ?string => InstallationTaskDetails::isOverdue($record) ? (string) __('order_ops.task.overdue') : ($record->scheduled_end_at === null ? null : (string) __('order_ops.task.until', ['time' => $record->scheduled_end_at->timezone($zone)->format(config()->string('regional.time_format'))]))),
                // Someone who sees every team's work needs to know whose a visit is.
                TextColumn::make('team.name')->label(__('admin.appointments.team'))->placeholder('—')->visible(static fn (): bool => ! (bool) Auth::user()?->hasRole(StaffRole::Installer->value)),
                TextColumn::make('kind')->label(__('store.appointment.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('mail.appointment.kind.'.$state)),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.appointments.statuses.'.$state)),
                TextColumn::make('contact_name')->label(__('store.appointment.name'))->visible($seesContact)
                    ->state(static fn (Appointment $record): string => $allowed($record) ? $record->contact_name : '—'),
                TextColumn::make('contact_phone')->label(__('store.checkout.phone'))->visible($seesContact)
                    ->state(static fn (Appointment $record): string => $allowed($record) ? $record->contact_phone : '—')
                    ->url(static fn (Appointment $record): ?string => $allowed($record) ? 'tel:'.$record->contact_phone : null),
                TextColumn::make('address')->label(__('store.appointment.address'))->wrap()->visible($seesContact)
                    ->state(static fn (Appointment $record): string => $allowed($record) ? (collect($record->address_snapshot ?? [])->only(['address_line', 'district', 'province', 'directions'])->filter()->implode(', ') ?: '—') : '—'),
                TextColumn::make('photos')->label(__('admin.task.photos'))
                    ->state(static fn (Appointment $record): string => (int) $record->getAttribute('before_photos_count').' / '.(int) $record->getAttribute('after_photos_count')),
            ])
            ->filters([InstallationTaskDetails::dayFilter()])
            ->defaultSort('scheduled_start_at')
            // The team works from a phone: each visit becomes a card, so its address and actions need no sideways scrolling.
            ->stackedOnMobile()
            ->recordActions($this->authorized([
                InstallationTaskDetails::details(),
                InstallationTaskDetails::directions(),
                InstallationTaskDetails::removePhoto(),
                InstallationTaskDetails::couldNotComplete(),
                Action::make('jobSheet')->label(__('documents_admin.installation_sheet.action'))->icon(Heroicon::OutlinedPrinter)
                    ->visible(static fn (Appointment $record): bool => $allowed($record) && app(InstallationSheet::class)->isAvailable($record))
                    ->action(fn (Appointment $record): StreamedResponse => $this->jobSheet($record)),
                Action::make('start')->label(__('admin.task.start'))->icon(Heroicon::OutlinedPlay)->visible(static fn (Appointment $record): bool => in_array($record->status, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value], true) && $record->kind !== 'showroom_visit')
                    ->action(fn (Appointment $record) => $this->guarded(fn (User $user) => app(InstallationCompletion::class)->start($record, $user->id))),
                Action::make('photos')->label(__('admin.task.add_photos'))->icon(Heroicon::OutlinedCamera)->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value)
                    ->schema([
                        Select::make('phase')->label(__('admin.task.phase'))->required()->options(['before' => __('admin.task.before'), 'after' => __('admin.task.after')]),
                        FileUpload::make('files')->label(__('admin.task.photos'))->required()->multiple()->image()->disk('local')->directory(self::PHOTO_UPLOAD_DIRECTORY)->visibility('private')->maxFiles(config()->integer('uploads.work_photo_max_files'))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                    ])
                    ->action(fn (Appointment $record, array $data, Action $action) => $this->storePhotos($record, (string) $data['phase'], (array) $data['files'], $action)),
                Action::make('sendCode')->label(__('admin.task.send_code'))->icon(Heroicon::OutlinedDevicePhoneMobile)->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value && $record->kind !== 'measurement' && CompletionRules::of($record)->customerConfirmation && self::textable($record))
                    ->requiresConfirmation()->modalDescription(static fn (Appointment $record): string => (string) __('admin.task.send_code_hint', ['phone' => $allowed($record) ? $record->contact_phone : '—']))
                    ->action(fn (Appointment $record) => $this->sendCode($record)),
                Action::make('measure')->label(__('measurement.task.action'))->icon(Heroicon::OutlinedViewfinderCircle)->color('success')->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value && $record->kind === 'measurement' && $record->order_id !== null)
                    ->schema(static fn (Appointment $record): array => [...MeasuredSizeFields::for($record), self::measurePhotos()])
                    ->action(fn (Appointment $record, array $data, Action $action) => $this->recordMeasurement($record, $data, $action)),
                Action::make('complete')->label(static fn (Appointment $record): string => (string) __($record->kind === 'measurement' ? 'order_ops.task.complete_visit' : 'admin.task.complete'))->icon(Heroicon::OutlinedCheckCircle)->color('success')->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value && ($record->kind !== 'measurement' || $record->order_id === null))
                    // HZM-44: not before the photos have reached the server.
                    ->disabled(static fn (Appointment $record): bool => self::photosMissing($record))
                    ->tooltip(static fn (Appointment $record): ?string => self::photosMissing($record) ? (string) __('admin.appointments.errors.photos_missing') : null)
                    ->schema(static fn (Appointment $record): array => VisitCompletionFields::for($record))
                    ->action(fn (Appointment $record, array $data, Action $action) => $this->complete($record, $data, $action)),
                Action::make('dispute')->label(__('admin.task.dispute'))->icon(Heroicon::OutlinedExclamationTriangle)->color('danger')->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::InProgress->value)
                    ->schema([Textarea::make('note')->label(__('admin.task.dispute_note'))->required()->maxLength(500)])
                    ->action(fn (Appointment $record, array $data) => $this->guarded(fn (User $user) => app(InstallationCompletion::class)->dispute($record, $user->id, (string) $data['note']))),
                Action::make('resume')->label(__('admin.task.resume'))->icon(Heroicon::OutlinedArrowPath)->visible(static fn (Appointment $record): bool => $record->status === AppointmentStatus::Disputed->value && $mine($record))
                    ->action(fn (Appointment $record) => $this->guarded(fn (User $user) => app(InstallationCompletion::class)->start($record, $user->id))),
            ]))
            ->emptyStateHeading(fn (): string => (string) __($this->hasOnlyLaterVisits() ? 'order_ops.task.none_today' : 'admin.task.empty'))
            ->emptyStateDescription(fn (): ?string => $this->hasOnlyLaterVisits() ? (string) __('order_ops.task.none_today_hint') : null);
    }

    /**
     * The default view lists today's work and what stayed open; an empty list while visits wait for later days must not claim there is no task at all (B-008).
     */
    private function hasOnlyLaterVisits(): bool
    {
        if (data_get($this->tableFilters, 'day.value') !== InstallationTaskDetails::TODAY) {
            return false;
        }

        return $this->scoped()->where('scheduled_start_at', '>', CarbonImmutable::now(app(GeneralSettings::class)->timezone)->endOfDay()->utc())->exists();
    }

    private static function textable(Appointment $record): bool
    {
        return app(PhoneNormalizer::class)->canReceiveSms($record->contact_phone);
    }

    private function jobSheet(Appointment $record): StreamedResponse
    {
        $user = Auth::user();
        $sheets = app(InstallationSheet::class);
        abort_unless($user instanceof User && self::canAccess() && $user->can('viewPersonalData', $record) && $sheets->isAvailable($record), 403);
        $pdf = $sheets->download($record, $user);

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, 'montaj-foyu-'.$record->public_id.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    /**
     * Every action also asks for the page permission itself: hiding a button is not the guard, and the records come from the
     * scoped query below.
     *
     * @param  list<Action>  $actions
     * @return list<Action>
     */
    private function authorized(array $actions): array
    {
        return array_map(static fn (Action $action): Action => $action->authorize(static fn (): bool => self::canAccess()), $actions);
    }

    /**
     * The visits this user may work on: an installer's own teams; anyone else with the page permission sees all (HZM-36).
     *
     * @return Builder<Appointment>
     */
    private function scoped(): Builder
    {
        $user = Auth::user();
        $query = Appointment::query()->whereIn('status', [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value, AppointmentStatus::InProgress->value, AppointmentStatus::Disputed->value])->whereNotNull('installation_team_id');

        if ($user instanceof User && $user->hasRole(StaffRole::Installer->value) && ! $user->hasAnyRole([StaffRole::Admin->value, StaffRole::SuperAdmin->value])) {
            $query->whereIn('installation_team_id', DB::table('installation_team_members')->where('user_id', $user->id)->select('installation_team_id'));
        }

        return $query;
    }

    /**
     * @param  array<int|string, mixed>  $files  temporary paths on the private disk written by the upload field
     */
    private function storePhotos(Appointment $record, string $phase, array $files, Action $action): void
    {
        $this->guarded(fn (User $user): ?string => $this->keepPhotos($record, $phase, $files, $user) === 0 && $files !== [] ? self::NOTHING_KEPT : null, $action);
    }

    /**
     * @param  array<int|string, mixed>  $files
     */
    private function keepPhotos(Appointment $record, string $phase, array $files, User $user): int
    {
        $disk = Storage::disk('local');
        $repeated = 0;

        // Only what the upload field wrote into its temporary folder is read. The files stay until every picture is kept, so a refused
        // step leaves the window open with its pictures still attached; a repeated picture is recognised and not stored twice.
        $paths = array_filter(array_map(strval(...), $files), static fn (string $path): bool => str_starts_with($path, self::PHOTO_UPLOAD_DIRECTORY.'/') && ! str_contains($path, '..'));

        foreach ($paths as $path) {
            $repeated += app(AppointmentPhotos::class)->add($record, $phase, (string) $disk->get($path), $user->id) ? 0 : 1;
        }

        $kept = count($paths) - $repeated;

        $disk->delete(array_values($paths));

        if ($repeated > 0) {
            Notification::make()->warning()->title(__('order_ops.task.repeated_photos', ['count' => $repeated]))->send();
        }

        return $kept;
    }

    private function sendCode(Appointment $record): void
    {
        $limits = app(RateLimits::class)->values('forms');
        $key = 'delivery-code:'.$record->id;

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            Notification::make()->danger()->title(__('admin.task.errors.too_many'))->send();

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        $this->guarded(fn (User $user) => app(InstallationCompletion::class)->sendCode($record, app()->getLocale()));
    }

    /**
     * The sizes the team measured go straight onto the order lines (Q-48); the team never sees a price (HZM-37).
     *
     * @param  array<string, mixed>  $data
     */
    private function recordMeasurement(Appointment $record, array $data, ?Action $action = null): void
    {
        $this->guarded(function (User $user) use ($record, $data): void {
            // The pictures first: recording the sizes closes the visit.
            $this->keepPhotos($record, 'before', (array) ($data['measure_photos'] ?? []), $user);
            app(MeasurementRecording::class)->record($record, $user->id, MeasuredSizeFields::sizesFrom($data), MeasuredSizeFields::pointsFrom($data));
        }, $action);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function complete(Appointment $record, array $data, ?Action $action = null): void
    {
        $answers = VisitCompletionFields::answersFrom($data);

        $this->guarded(fn (User $user) => app(InstallationCompletion::class)->complete($record, $user->id, $answers['done'], (string) ($data['method'] ?? ''), (string) ($data['proof'] ?? ''), app()->getLocale(), isset($data['signature']) ? (string) $data['signature'] : null, $answers['not_applicable'], isset($data['result_note']) ? (string) $data['result_note'] : null), $action);
    }

    private static function photosMissing(Appointment $record): bool
    {
        $minimum = max(1, app(ServiceSettings::class)->installation_min_photos);
        $photos = app(AppointmentPhotos::class);

        return array_any(CompletionRules::of($record)->photoPhases, static fn (string $phase): bool => $photos->count($record, $phase) < $minimum);
    }

    private static function measurePhotos(): FileUpload
    {
        return FileUpload::make('measure_photos')->label(__('visit_checklist.measure_photos'))->multiple()->image()->disk('local')->directory(self::PHOTO_UPLOAD_DIRECTORY)->visibility('private')
            ->maxFiles(config()->integer('uploads.work_photo_max_files'))->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes());
    }

    /**
     * A refused step keeps the window it came from open, so nothing the team and the customer entered is lost.
     *
     * @param  callable(User): mixed  $step
     */
    private function guarded(callable $step, ?Action $action = null): void
    {
        $user = Auth::user();
        abort_unless($user instanceof User && self::canAccess(), 403);

        try {
            // Pictures that were all kept before are told so by their own notice; "done" would claim something new happened.
            if ($step($user) === self::NOTHING_KEPT) {
                return;
            }
        } catch (AppointmentException $exception) {
            Notification::make()->danger()->title(__('admin.appointments.errors.'.$exception->reason))->send();
            $action?->halt();

            return;
        } catch (MeasurementException $exception) {
            Notification::make()->danger()->title(__('measurement.errors.'.$exception->reason))->send();
            $action?->halt();

            return;
        } catch (OtpThrottledException|OtpDeliveryException) {
            Notification::make()->danger()->title(__('admin.task.errors.code_not_sent'))->send();

            return;
        }

        Notification::make()->success()->title(__('admin_common.done'))->send();
    }
}
