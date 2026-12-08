<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments\RelationManagers;

use App\Enums\LegalVersionStatus;
use App\Exceptions\Legal\LegalVersionException;
use App\Filament\Resources\LegalDocuments\Actions\LegalTextActions;
use App\Filament\Schemas\RichTextField;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\RichText;
use App\Services\Legal\LegalAppendices;
use App\Services\Legal\LegalPages;
use App\Services\Legal\LegalReviewPdf;
use App\Services\Legal\LegalVersionService;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Settings\GeneralSettings;
use App\Settings\SecuritySettings;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The versions of one legal document: draft, edit, send to the lawyer, record the approval, publish (YSL-05…YSL-12).
 * Every action checks the permission and the state again; the service enforces the life cycle and the segregation of duties.
 */
final class VersionsRelationManager extends RelationManager
{
    #[\Override]
    protected static string $relationship = 'versions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.legal.versions');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('model_labels.relation.legal_version.one'))
            ->pluralModelLabel((string) __('model_labels.relation.legal_version.many'))
            ->recordTitleAttribute('version_no')
            // Always visible on the legal text screen, whatever the versions' states (ICR-62).
            ->description((string) __('legal_review.warning'))
            ->columns([
                TextColumn::make('locale')->label(__('admin.legal.locale'))->badge(),
                TextColumn::make('version_no')->label(__('admin.legal.version')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state, LegalDocumentVersion $record): string => self::isScheduled($record)
                    ? (string) __('order_ops.legal.scheduled', ['date' => app(ShopClock::class)->panelDateTime($record->getAttribute('effective_at'))])
                    : (string) __('admin.legal.statuses.'.$state))
                    ->color(static fn (LegalDocumentVersion $record): ?string => self::isScheduled($record) ? 'info' : null),
                TextColumn::make('effective_at')->label(__('admin.legal.effective'))->dateTime()->placeholder('—'),
                TextColumn::make('content_hash')->label(__('admin.legal.hash'))->formatStateUsing(static fn (string $state): string => substr($state, 0, 12)),
                TextColumn::make('drafted_by')->label(__('admin.legal.drafted_by'))->formatStateUsing(static fn (string $state): string => (string) __('admin.legal.drafters.'.$state)),
                TextColumn::make('publisher.name')->label(__('admin.legal.published_by'))->placeholder('—'),
                TextColumn::make('approver_name')->label(__('admin.legal.approver'))->placeholder('—'),
                // How many orders, members and consent records rest on this text; counted, never listed (BR-04).
                TextColumn::make('usage')->label(__('order_ops.legal.usage'))->state(static fn (LegalDocumentVersion $record): string => (string) __('order_ops.legal.usage_counts', [
                    'orders' => DB::table('order_legal_acceptances')->where('legal_document_version_id', $record->id)->count(),
                    'members' => DB::table('user_legal_acceptances')->where('legal_document_version_id', $record->id)->count(),
                    'consents' => DB::table('consents')->where('legal_document_version_id', $record->id)->count(),
                ])),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                Action::make('draft')->label(__('admin.legal.new_draft'))
                    ->visible(fn (): bool => $this->may('update'))
                    ->schema(fn (): array => [
                        Select::make('locale')->label(__('admin.legal.locale'))->required()->live()->options(static fn (): array => app(Locales::class)->active()->pluck('name', 'code')->all())
                            // The new draft starts from what is in force, so a correction does not begin on an empty page.
                            ->afterStateUpdated(fn (?string $state, Set $set): mixed => $set('body', $state === null ? null : RichText::forEditor(app(LegalVersionService::class)->startingText($this->document()->id, $state)))),
                        RichTextField::make('body')->label(__('admin.legal.body'))->required()->helperText(__('admin.legal.body_format')),
                        Textarea::make('main_language')->label(__('order_ops.legal.main_language'))->rows(10)->disabled()->dehydrated(false)
                            ->visible(static fn (Get $get): bool => filled($get('locale')) && $get('locale') !== app(Locales::class)->default()->code)
                            ->formatStateUsing(fn (): ?string => ($text = app(LegalVersionService::class)->publishedText($this->document()->id, app(Locales::class)->default()->code)) === null ? null : RichText::plain($text, true)),
                    ])
                    ->action(function (array $data): void {
                        $this->guarded('update');

                        try {
                            $id = app(LegalVersionService::class)->createDraft($this->document()->id, (string) $data['locale'], (string) $data['body'], LegalVersionService::DRAFTED_BY_HUMAN, $this->actor()->id);
                        } catch (LegalVersionException $exception) {
                            Notification::make()->danger()->title($exception->userMessage())->send();

                            return;
                        }

                        $this->audit('draft_created', $id);
                        Notification::make()->success()->title(__('admin_common.done'))->send();
                    }),
            ])
            ->recordActions([
                LegalTextActions::view(),
                Action::make('openLive')->label(__('order_ops.legal.open_live'))->color('gray')->openUrlInNewTab()
                    ->visible(fn (LegalDocumentVersion $record): bool => $record->status === LegalVersionStatus::Published->value && $this->liveUrl($record) !== null)
                    ->url(fn (LegalDocumentVersion $record): ?string => $this->liveUrl($record)),
                LegalTextActions::compare(),
                $this->draftFromAction(),
                Action::make('cancelSchedule')->label(__('order_ops.legal.cancel_schedule'))->color('danger')->requiresConfirmation()
                    ->visible(fn (LegalDocumentVersion $record): bool => self::isScheduled($record) && $this->holds('publish_legal_page'))
                    ->action(function (LegalDocumentVersion $record): void {
                        abort_unless($this->holds('publish_legal_page'), 403);
                        $this->step(null, $record, 'schedule_cancelled', fn (LegalVersionService $service) => $service->cancelSchedule($record->id));
                    }),
                $this->reviewPdfAction(),
                Action::make('edit')->label(__('admin.legal.edit'))
                    ->visible(fn (LegalDocumentVersion $record): bool => in_array($record->status, [LegalVersionStatus::Draft->value, LegalVersionStatus::Approved->value], true) && $this->may('update'))
                    ->fillForm(static fn (LegalDocumentVersion $record): array => ['body' => RichText::forEditor($record->body)])
                    ->schema([RichTextField::make('body')->label(__('admin.legal.body'))->required()->helperText(__('admin.legal.body_format'))])
                    ->action(fn (LegalDocumentVersion $record, array $data) => $this->step('update', $record, 'edited', fn (LegalVersionService $service) => $service->edit($record->id, (string) $data['body'], $this->actor()->id))),
                Action::make('submit')->label(__('admin.legal.submit'))
                    ->visible(fn (LegalDocumentVersion $record): bool => $record->status === LegalVersionStatus::Draft->value && $this->may('update'))
                    ->action(fn (LegalDocumentVersion $record) => $this->step('update', $record, 'submitted', fn (LegalVersionService $service) => $service->submitForReview($record->id))),
                Action::make('return')->label(__('admin.legal.return'))
                    ->visible(fn (LegalDocumentVersion $record): bool => $record->status === LegalVersionStatus::InLegalReview->value && $this->may('update'))
                    ->action(fn (LegalDocumentVersion $record) => $this->step('update', $record, 'returned', fn (LegalVersionService $service) => $service->requestChanges($record->id))),
                Action::make('approve')->label(__('admin.legal.approve'))
                    ->visible(fn (LegalDocumentVersion $record): bool => $record->status === LegalVersionStatus::InLegalReview->value && $this->holds('record_legal_approval'))
                    ->schema([
                        TextInput::make('approver_name')->label(__('admin.legal.approver'))->required()->maxLength(150),
                        TextInput::make('approver_title')->label(__('admin.legal.approver_title'))->maxLength(100),
                        Textarea::make('note')->label(__('admin.legal.note'))->maxLength(500),
                        FileUpload::make('proof')->label(__('admin.legal.proof'))->helperText(__('admin.legal.proof_hint'))->disk(LegalVersionService::PROOF_DISK)->directory('legal-approvals')->visibility('private')->acceptedFileTypes(['application/pdf', 'image/png', 'image/jpeg'])->maxSize(static fn (): int => app(SecuritySettings::class)->uploadFieldLimitKilobytes()),
                    ])
                    ->action(function (LegalDocumentVersion $record, array $data): void {
                        abort_unless($this->holds('record_legal_approval'), 403);
                        $this->step(null, $record, 'approved', fn (LegalVersionService $service) => $service->recordApproval($record->id, $this->actor()->id, (string) $data['approver_name'], $data['approver_title'] ?? null, $data['note'] ?? null, filled($data['proof'] ?? null) ? (string) $data['proof'] : null));
                    }),
                Action::make('publish')->label(__('admin.legal.publish'))
                    ->visible(fn (LegalDocumentVersion $record): bool => in_array($record->status, [LegalVersionStatus::Draft->value, LegalVersionStatus::InLegalReview->value, LegalVersionStatus::Approved->value], true) && $this->holds('publish_legal_page'))
                    ->disabled(static fn (LegalDocumentVersion $record): bool => $record->status !== LegalVersionStatus::Approved->value)
                    ->tooltip(static fn (LegalDocumentVersion $record): ?string => $record->status === LegalVersionStatus::Approved->value ? null : (string) __('admin.legal.needs_approval'))
                    ->schema([DateTimePicker::make('effective_at')->label(__('admin.legal.effective'))->helperText(__('admin.legal.effective_hint'))->timezone(static fn (): string => app(GeneralSettings::class)->timezone)->default(now())
                        // The start cannot lie in the past; the form's own default is a few minutes old when it is sent.
                        ->minDate(static fn () => now()->subMinutes(config()->integer('legal.publish_past_tolerance_minutes')))])
                    ->action(function (LegalDocumentVersion $record, array $data): void {
                        abort_unless($this->holds('publish_legal_page'), 403);
                        $this->step(null, $record, 'published', fn (LegalVersionService $service): LegalVersionStatus => $service->publish($record->id, isset($data['effective_at']) ? CarbonImmutable::parse((string) $data['effective_at'], 'UTC') : null, (int) Auth::id()));
                    }),
            ]);
    }

    private function liveUrl(LegalDocumentVersion $record): ?string
    {
        return app(LegalPages::class)->link((string) $this->document()->getAttribute('code_key'), (string) $record->getAttribute('locale'))['url'] ?? null;
    }

    private static function isScheduled(LegalDocumentVersion $record): bool
    {
        $effective = $record->getRawOriginal('effective_at');

        return $record->status === LegalVersionStatus::Approved->value && $effective !== null;
    }

    private function draftFromAction(): Action
    {
        return Action::make('draftFrom')->label(__('order_ops.legal.draft_from'))->color('gray')->requiresConfirmation()
            ->visible(fn (): bool => $this->may('update'))
            ->action(function (LegalDocumentVersion $record): void {
                $this->guarded('update');
                abort_unless($record->legal_document_id === $this->document()->id, 404);

                try {
                    $id = app(LegalVersionService::class)->createDraft($this->document()->id, (string) $record->getAttribute('locale'), (string) $record->getAttribute('body'), LegalVersionService::DRAFTED_BY_HUMAN, $this->actor()->id);
                } catch (LegalVersionException $exception) {
                    Notification::make()->danger()->title($exception->userMessage())->send();

                    return;
                }

                $this->audit('draft_created', $id);
                Notification::make()->success()->title(__('admin_common.done'))->send();
            });
    }

    /**
     * The PDF sent to the lawyer; the approval is then recorded on the same version.
     */
    private function reviewPdfAction(): Action
    {
        return Action::make('reviewPdf')->label(__('legal_review.download'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
            ->visible(fn (): bool => $this->may('view'))
            ->action(function (LegalDocumentVersion $record): StreamedResponse {
                $this->guarded('view');
                $document = $this->document();
                abort_unless($record->legal_document_id === $document->id, 404);
                $pdf = app(LegalReviewPdf::class);
                $content = $pdf->output($document, $record);
                $this->audit('review_pdf_downloaded', $record->id);

                return response()->streamDownload(static function () use ($content): void {
                    echo $content;
                }, $pdf->fileName($document, $record), ['Content-Type' => 'application/pdf']);
            });
    }

    /**
     * @param  callable(LegalVersionService): mixed  $change
     */
    private function step(?string $ability, LegalDocumentVersion $record, string $event, callable $change): void
    {
        if ($ability !== null) {
            $this->guarded($ability);
        }

        try {
            $result = $change(app(LegalVersionService::class));
        } catch (LegalVersionException $exception) {
            Notification::make()->danger()->title($exception->userMessage())->send();

            return;
        }

        // A publication planned for later is recorded and named as such.
        $scheduled = $event === 'published' && $result === LegalVersionStatus::Approved;
        $this->audit($scheduled ? 'scheduled' : $event, $record->id);
        Notification::make()->success()->title($scheduled ? __('admin.legal.scheduled') : __('admin_common.done'))->send();

        if (in_array($event, ['submitted', 'published'], true)) {
            $this->warnAboutMissingAppendix($record);
        }
    }

    /**
     * A pre-information text written by hand carries no withdrawal form unless the writer pasted it (only the importer appends it).
     */
    private function warnAboutMissingAppendix(LegalDocumentVersion $record): void
    {
        $appendices = app(LegalAppendices::class);
        $locale = (string) $record->getAttribute('locale');
        $missing = $appendices->missing((string) $this->document()->getAttribute('code_key'), $locale, (string) DB::table('legal_document_versions')->where('id', $record->id)->value('body'));

        if ($missing !== null) {
            Notification::make()->warning()->title($appendices->warning($missing, $locale))->persistent()->send();
        }
    }

    private function document(): LegalDocument
    {
        $owner = $this->getOwnerRecord();
        assert($owner instanceof LegalDocument);

        return $owner;
    }

    private function actor(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function may(string $ability): bool
    {
        return $this->actor()->can($ability, $this->document());
    }

    private function holds(string $permission): bool
    {
        return $this->actor()->can($permission);
    }

    private function guarded(string $ability): void
    {
        abort_unless($this->may($ability), 403);
    }

    private function audit(string $event, int $versionId): void
    {
        app(AuditLogger::class)->record('legal', $event, 'Legal text '.$event, ['document' => $this->document()->code_key, 'locale' => LegalDocumentVersion::query()->whereKey($versionId)->value('locale'), 'version_id' => $versionId], $this->document(), $this->actor());
    }
}
