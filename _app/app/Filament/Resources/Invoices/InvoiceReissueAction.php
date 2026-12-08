<?php

declare(strict_types=1);

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoiceStatus;
use App\Exceptions\Invoicing\InvoiceException;
use App\Models\Invoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Invoicing\InvoiceIssuer;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * A new sale document in place of one the integrator cancelled or refused (J-03, ADR-0626): offered on the cancelled sale document
 * until its replacement exists; the new document's own operation key makes a second click return the same one.
 */
final class InvoiceReissueAction
{
    public static function make(): Action
    {
        return Action::make('reissueSale')
            ->label(__('admin_invoice_notice.reissue'))
            ->requiresConfirmation()
            ->modalDescription(__('admin_invoice_notice.reissue_help'))
            ->visible(static fn (Invoice $record): bool => self::offered($record) && self::may($record))
            ->action(static function (Invoice $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::may($record), 403);

                try {
                    $publicId = app(InvoiceIssuer::class)->reissueSale($record->public_id);
                    app(AuditLogger::class)->record('invoice', 'sale_reissued', 'New sale document requested in place of a cancelled one', ['replacement' => $publicId], $record, $actor);
                    Notification::make()->title(__('admin_invoice_notice.reissued'))->success()->send();
                } catch (InvoiceException $exception) {
                    Notification::make()->title($exception->userMessage())->warning()->send();
                }
            });
    }

    private static function offered(Invoice $record): bool
    {
        return $record->kind === 'sale' && $record->status === InvoiceStatus::Cancelled->value
            && ! DB::table('invoices')->where('replaces_invoice_id', $record->id)->exists();
    }

    private static function may(Invoice $record): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('update', $record);
    }
}
