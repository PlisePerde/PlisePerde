<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\PrivacyRequest;
use Closure;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Auth;

/**
 * The profile sections for addresses, visits, messages and data-protection requests; each follows the permission of its own
 * module (docs/06-panels/blueprints/admin-customer.md, V-02).
 */
final class CustomerProfileSections
{
    /**
     * @return list<Section>
     */
    public static function make(): array
    {
        $mayList = static fn (string $model): Closure => static fn (): bool => (bool) Auth::user()?->can('viewAny', $model);
        $text = static fn (string $name, string $label): TextEntry => TextEntry::make($name)->label($label);
        $linked = static fn (string $name, string $label): TextEntry => TextEntry::make($name)->label($label)->url(static function (TextEntry $component): ?string {
            $row = $component->getContainer()->getConstantState();

            return is_array($row) && is_string($row['url'] ?? null) ? $row['url'] : null;
        });
        $list = static fn (string $name, Closure $rows, array $columns): RepeatableEntry => RepeatableEntry::make($name)->hiddenLabel()->contained(false)->columns(count($columns))->maxItemsForProcessing(100)->placeholder('—')->state($rows)->schema($columns);

        return [
            Section::make(__('order_ops.profile.addresses'))->visible(static fn (): bool => (bool) Auth::user()?->can('view_personal_data'))->schema([
                $list('address_rows', static fn (Customer $record): array => CustomerProfileRows::addresses($record), [$text('label', (string) __('order_ops.profile.label')), $text('text', (string) __('order_ops.profile.address'))]),
            ]),
            Section::make(__('order_ops.profile.appointments'))->visible($mayList(Appointment::class))->schema([
                $list('appointment_rows', static fn (Customer $record): array => CustomerProfileRows::appointments($record), [$linked('date', (string) __('customer_rows.date')), $text('kind', (string) __('store.appointment.kind')), $text('status', (string) __('admin_common.status'))]),
            ]),
            Section::make(__('order_ops.profile.messages'))->visible($mayList(MessageLog::class))->collapsed()->schema([
                $list('message_rows', static fn (Customer $record): array => CustomerProfileRows::messages($record), [$text('date', (string) __('customer_rows.date')), $text('template', (string) __('admin.notifications.template')), $text('channel', (string) __('order_ops.appointment.channel')), $text('status', (string) __('admin_common.status'))]),
            ]),
            Section::make(__('order_ops.profile.privacy'))->visible($mayList(PrivacyRequest::class))->schema([
                $list('privacy_rows', static fn (Customer $record): array => CustomerProfileRows::privacyRequests($record), [$linked('date', (string) __('customer_rows.date')), $text('kind', (string) __('privacy_admin.kind')), $text('status', (string) __('privacy_admin.status'))]),
            ]),
        ];
    }
}
