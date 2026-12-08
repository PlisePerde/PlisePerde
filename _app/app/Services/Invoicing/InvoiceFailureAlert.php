<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Tells the staff who handle invoices that a legal document could not be cut (Q-88: alerts go to the admins). One alert
 * per failing document: the row is claimed through `failure_alerted_at`, which is cleared again once the document is issued.
 */
final class InvoiceFailureAlert
{
    private const string PERMISSION = 'Update:Invoice';

    public function notify(int $invoiceId, string $orderNumber): void
    {
        try {
            if (DB::table('invoices')->where('id', $invoiceId)->whereNull('failure_alerted_at')->update(['failure_alerted_at' => now()]) !== 1) {
                return;
            }

            // One query picks everyone who may update invoices (the super admin passes every gate); no permission lookup per person.
            $superAdmin = config()->string('filament-shield.super_admin.name');
            $recipients = User::query()
                ->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))
                ->where(static fn ($who) => $who->permission(self::PERMISSION)->orWhereHas('roles', static fn ($roles) => $roles->whereIn('name', [$superAdmin])))
                ->get();

            foreach ($recipients as $user) {
                app(StaffInbox::class)->deliver($user, new StaffNotice((string) __('e_invoice.alert.title', ['order' => $orderNumber]), StaffNoticeLevel::Danger, (string) __('e_invoice.alert.body')));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
