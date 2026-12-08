<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\OrderAddressKind;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\InvoiceArchive;
use App\Services\Invoicing\InvoiceIssuedNotice;
use App\Services\Invoicing\InvoiceIssuer;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Who a document is made out to, sending it again, and working on several documents at once
 * (docs/06-panels/blueprints/admin-invoice.md, J-05 to J-07).
 */
final class InvoiceListTools
{
    public static function recipientColumn(): TextColumn
    {
        return TextColumn::make('recipient')->label(__('order_ops.invoice.recipient'))->placeholder('—')->wrap()
            ->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))
            ->state(static fn (Invoice $record): ?string => self::recipient($record->order_id))
            ->searchable(query: static fn (Builder $query, string $search): Builder => self::whereRecipient($query, $search));
    }

    public static function resendAction(): Action
    {
        return Action::make('resend')->label(__('order_ops.invoice.resend'))->requiresConfirmation()
            ->visible(static fn (Invoice $record): bool => $record->status === InvoiceStatus::Issued->value && self::may($record))
            ->action(static function (Invoice $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record) && $record->status === InvoiceStatus::Issued->value, 403);

                try {
                    $sent = app(InvoiceIssuedNotice::class)->resend($record);
                } catch (Throwable $exception) {
                    report($exception);
                    $sent = false;
                }

                if ($sent) {
                    app(AuditLogger::class)->record('invoice', 'emailed_again', 'Invoice e-mail sent again', [], $record, $actor);
                }

                $notification = Notification::make()->title(__($sent ? 'order_ops.invoice.resent' : 'order_ops.invoice.not_sent'));
                ($sent ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * @return list<BulkAction>
     */
    public static function bulkActions(): array
    {
        return [self::retrySelected(), self::downloadSelected()];
    }

    private static function retrySelected(): BulkAction
    {
        return BulkAction::make('retrySelected')->label(__('order_ops.invoice.retry_selected'))->requiresConfirmation()->deselectRecordsAfterCompletion()
            ->visible(static fn (): bool => self::mayUpdate())
            ->action(static function (Collection $records): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::mayUpdate(), 403);
                $done = 0;
                $failed = 0;

                foreach ($records as $record) {
                    if (! $record instanceof Invoice || ! self::may($record) || ! self::retryable($record)) {
                        continue;
                    }

                    app(AuditLogger::class)->record('invoice', 'retried', 'Invoice issuing retried', ['bulk' => true], $record, $actor);

                    try {
                        app(InvoiceIssuer::class)->process($record->public_id);
                        $done++;
                    } catch (InvoiceException) {
                        // The reason stays on the document and is read in the error column.
                        $failed++;
                    }
                }

                $notification = Notification::make()->title(__('order_ops.invoice.retried', ['done' => $done, 'failed' => $failed]));
                ($failed === 0 ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function downloadSelected(): BulkAction
    {
        return BulkAction::make('downloadSelected')->label(__('order_ops.invoice.download_selected'))->deselectRecordsAfterCompletion()
            ->action(static function (Collection $records): ?BinaryFileResponse {
                $actor = Auth::user();
                abort_unless($actor instanceof User, 403);
                $allowed = $records->filter(static fn (mixed $record): bool => $record instanceof Invoice && $actor->can('view', $record));
                $limit = config()->integer('documents.bulk_max_items');

                if ($allowed->count() > $limit) {
                    Notification::make()->title(__('order_ops.invoice.too_many', ['limit' => $limit]))->warning()->send();

                    return null;
                }

                $archive = app(InvoiceArchive::class)->zip($allowed, $actor);

                if ($archive === null) {
                    Notification::make()->title(__('e_invoice.invoice.no_file'))->warning()->send();

                    return null;
                }

                return response()->download($archive['path'], __('order_ops.invoice.archive_name').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
            });
    }

    public static function retryable(Invoice $record): bool
    {
        return in_array($record->status, [InvoiceStatus::Failed->value, InvoiceStatus::Pending->value], true) && $record->provider !== 'manual';
    }

    private static function recipient(int $orderId): ?string
    {
        $address = DB::table('order_addresses')->where('order_id', $orderId)->orderByRaw('case when kind = ? then 0 else 1 end', [OrderAddressKind::Billing->value])->first(['company_name', 'first_name', 'last_name']);

        if ($address === null) {
            return null;
        }

        $name = trim((string) ($address->company_name ?: $address->first_name.' '.$address->last_name));

        return $name === '' ? null : $name;
    }

    /**
     * Every typed word must be in the company name or in the person's name.
     *
     * @param  Builder<Invoice>  $query
     * @return Builder<Invoice>
     */
    private static function whereRecipient(Builder $query, string $search): Builder
    {
        $matches = DB::table('order_addresses')->select('order_id');

        foreach (array_filter(explode(' ', trim($search))) as $word) {
            $like = '%'.$word.'%';
            $matches->where(static fn (QueryBuilder $q): QueryBuilder => $q->whereLike('company_name', $like)->orWhereLike('first_name', $like)->orWhereLike('last_name', $like));
        }

        $query->getQuery()->whereIn('invoices.order_id', $matches);

        return $query;
    }

    private static function mayUpdate(): bool
    {
        return (bool) Auth::user()?->can('Update:Invoice');
    }

    private static function may(Invoice $record): bool
    {
        return (bool) Auth::user()?->can('update', $record);
    }
}
