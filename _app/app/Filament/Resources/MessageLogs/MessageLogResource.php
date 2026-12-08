<?php

declare(strict_types=1);

namespace App\Filament\Resources\MessageLogs;

use App\Contracts\AutomationInterface;
use App\Enums\MessageChannel;
use App\Enums\MessageLogPurpose;
use App\Enums\MessageLogStatus;
use App\Filament\Resources\MessageLogs\Pages\ListMessageLogs;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\CodeExplanation;
use App\Filament\Support\NotificationTemplateActions;
use App\Filament\Support\RelatedSearch;
use App\Filament\Support\RowLookup;
use App\Models\MessageLog;
use App\Models\Order;
use App\Services\Automations\AutomationRegistry;
use App\Services\Messaging\MessageResend;
use App\Settings\GeneralSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Send log at /admin/message-log/ (BLD-47, BLD-48): read-only, recipients masked, no message body.
 */
final class MessageLogResource extends Resource
{
    #[\Override]
    protected static ?string $model = MessageLog::class;

    #[\Override]
    protected static ?string $slug = 'message-log';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('queued_at')->label(__('admin.notifications.when'))->dateTime()->sortable(),
                TextColumn::make('template_key')->label(__('admin.notifications.template'))->badge()->formatStateUsing(static fn (string $state): string => trans()->has('mail_templates.'.$state) ? (string) __('mail_templates.'.$state) : $state)->searchable(),
                TextColumn::make('channel')->label(__('admin.notifications.channel'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.notifications.channels.'.$state)),
                TextColumn::make('purpose')->label(__('admin.notifications.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin.notifications.kinds.'.$state)),
                TextColumn::make('status')->label(__('admin.notifications.status'))->badge(),
                TextColumn::make('order_number')->label(__('order_ops.messages.order'))->placeholder('—')
                    ->url(static fn (MessageLog $record): ?string => self::orderUrl($record))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => RelatedSearch::apply($query, 'order_id', 'orders', 'order_number', $search)),
                TextColumn::make('recipient_masked')->label(__('admin.notifications.recipient'))->placeholder('—')->searchable(),
                TextColumn::make('locale')->label(__('admin.notifications.language')),
                TextColumn::make('template_version')->label(__('notification_templates.version'))->placeholder(__('notification_templates.default_text'))->prefix('v')->toggleable(),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['order_number' => RowLookup::value('orders', 'order_number', 'message_logs', 'order_id')]))
            ->defaultSort('queued_at', 'desc')
            // The log only grows and is read forwards and backwards: a cursor keeps every page equally cheap (contract §7).
            ->paginationMode(PaginationMode::Cursor)
            ->filters([
                SelectFilter::make('status')->label(__('admin.notifications.status'))->options(self::statusOptions()),
                SelectFilter::make('channel')->label(__('admin.notifications.channel'))->options(self::channelOptions()),
                SelectFilter::make('template_key')->label(__('admin.notifications.template'))->searchable()
                    ->options(static fn (): array => collect((array) __('mail_templates'))->filter(static fn (mixed $name): bool => is_string($name))->sort()->all()),
                SelectFilter::make('purpose')->label(__('admin.notifications.kind'))->options(EnumOptions::for(MessageLogPurpose::class)),
                SelectFilter::make('automation')->label(__('admin_automation.automation'))->options(static fn (): array => self::automationOptions())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when($data['value'] ?? null, static fn (Builder $q, string $key): Builder => $q->whereRaw('template_key = ?', [app(AutomationRegistry::class)->find($key)->templateKey()]))),
                Filter::make('period')->label(__('admin.notifications.period'))
                    ->schema([DatePicker::make('from')->label(__('admin.notifications.from')), DatePicker::make('until')->label(__('admin.notifications.until'))])
                    ->query(static fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereRaw('queued_at >= ?', [self::dayStartUtc($date)]))
                        ->when($data['until'] ?? null, static fn (Builder $q, string $date): Builder => $q->whereRaw('queued_at < ?', [self::dayStartUtc($date)->addDay()])))
                    ->indicateUsing(static fn (array $data): array => array_values(array_filter([
                        filled($data['from'] ?? null) ? __('admin.notifications.from').': '.$data['from'] : null,
                        filled($data['until'] ?? null) ? __('admin.notifications.until').': '.$data['until'] : null,
                    ]))),
            ])
            ->recordActions([
                ViewAction::make()->label(__('admin_queue_tables.view'))->modalSubmitAction(false)->schema(self::detail()),
                Action::make('resend')->label(__('notification_templates.resend.action'))->icon(Heroicon::OutlinedArrowPath)->color('gray')
                    ->visible(static fn (MessageLog $record): bool => NotificationTemplateActions::mayChange() && app(MessageResend::class)->canResend($record))
                    ->requiresConfirmation()->modalDescription(__('notification_templates.resend.confirm'))
                    ->action(static function (MessageLog $record): void {
                        // The permission is checked again where the mail leaves, not only where the button shows.
                        abort_unless(NotificationTemplateActions::mayChange(), 403);
                        $sent = app(MessageResend::class)->resend($record);
                        Notification::make()->title(__($sent ? 'notification_templates.resend.sent' : 'notification_templates.resend.held'))->{$sent ? 'success' : 'warning'}()->send();
                    }),
            ]);
    }

    private static function orderUrl(MessageLog $record): ?string
    {
        $orderId = $record->getAttribute('order_id');
        $order = $orderId === null ? null : Order::query()->find($orderId);

        return $order instanceof Order && OrderResource::canView($order) ? OrderResource::getUrl('view', ['record' => $order]) : null;
    }

    /**
     * @return array<int, mixed>
     */
    private static function detail(): array
    {
        return [
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                TextEntry::make('template_key')->label(__('admin.notifications.template'))->formatStateUsing(static fn (string $state): string => trans()->has('mail_templates.'.$state) ? (string) __('mail_templates.'.$state) : $state),
                TextEntry::make('status')->label(__('admin.notifications.status'))->badge(),
                TextEntry::make('recipient_masked')->label(__('admin.notifications.recipient'))->placeholder('—'),
                TextEntry::make('provider')->label(__('admin_queue_tables.provider')),
                TextEntry::make('locale')->label(__('admin.notifications.language')),
                TextEntry::make('template_version')->label(__('notification_templates.version'))->placeholder(__('notification_templates.default_text'))->prefix('v'),
                TextEntry::make('attempt_count')->label(__('failed_jobs.attempts')),
                TextEntry::make('channel')->label(__('admin.notifications.channel'))->formatStateUsing(static fn (string $state): string => (string) __('admin.notifications.channels.'.$state)),
                TextEntry::make('queued_at')->label(__('order_ops.messages.queued_at'))->dateTime(),
                TextEntry::make('sent_at')->label(__('order_ops.messages.sent_at'))->dateTime()->placeholder('—'),
                TextEntry::make('delivered_at')->label(__('order_ops.messages.delivered_at'))->dateTime()->placeholder('—'),
                TextEntry::make('provider_message_id')->label(__('order_ops.messages.provider_id'))->placeholder('—')->copyable(),
                TextEntry::make('error_code')->label(__('admin_queue_tables.error_reason'))->placeholder('—')->columnSpanFull()
                    ->formatStateUsing(static fn (string $state): ?string => CodeExplanation::of('order_ops.messages.reasons', $state)),
            ]),
        ];
    }

    /**
     * Midnight of the picked day in the shop's time zone, as the UTC instant the `queued_at` column stores: the filter compares the
     * raw column (an index can serve it) and a day means the staff's day, not the UTC one.
     */
    private static function dayStartUtc(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, app(GeneralSettings::class)->timezone)->startOfDay()->utc();
    }

    /**
     * Automations that send messages, by their card name.
     *
     * @return array<string, string>
     */
    private static function automationOptions(): array
    {
        return collect(app(AutomationRegistry::class)->all())->filter(static fn (AutomationInterface $automation): bool => $automation->templateKey() !== null)
            ->mapWithKeys(static fn (AutomationInterface $automation, string $key): array => [$key => (string) __('admin_automation.name.'.$key)])->all();
    }

    /**
     * @return array<string, string>
     */
    private static function statusOptions(): array
    {
        return EnumOptions::for(MessageLogStatus::class);
    }

    /**
     * @return array<string, string>
     */
    private static function channelOptions(): array
    {
        return EnumOptions::for(MessageChannel::class);
    }

    public static function getPages(): array
    {
        return ['index' => ListMessageLogs::route('/')];
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.message_log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.notifications.logs');
    }
}
