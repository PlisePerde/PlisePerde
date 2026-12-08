<?php

declare(strict_types=1);

namespace App\Filament\Resources\ReturnRequests\Schemas;

use App\Filament\Resources\ReturnRequests\Actions\ReturnAmounts;
use App\Filament\Resources\ReturnRequests\RefundDueColumn;
use App\Filament\Resources\ReturnRequests\ReturnStatusLabel;
use App\Filament\Schemas\OrderInvoicesSection;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Returns\MeasuredByShop;
use App\Services\Returns\MeasureGuarantee;
use App\Services\Returns\RefundAccounts;
use App\Services\Returns\ReturnHistory;
use App\Services\Returns\ReturnPhotoShelf;
use App\Services\Returns\ReturnRefunds;
use App\Services\Returns\ReturnShares;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * One return as staff read it: the request, the money preview (IAD-25), the shipping terms, the refund account masked (IAD-29),
 * the lines with measured sizes (IAD-08, IAD-09) and service decisions, the history with actor and reason (IAD-23) and the
 * order's legal documents.
 */
final class ReturnRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([self::summary(), ReturnCustomerSection::make(), self::photos(), self::shipping(), self::account(), self::lines(), self::history(), OrderInvoicesSection::make()]);
    }

    private static function summary(): Section
    {
        return Section::make(__('admin.returns.title'))->columns(3)->schema([
            TextEntry::make('refund_due')->label(__('refund_due.label'))->badge()->columnSpanFull()
                ->state(static fn (ReturnRequest $record): ?string => RefundDueColumn::text($record))
                ->color(static fn (ReturnRequest $record): string => RefundDueColumn::color($record))
                ->visible(static fn (ReturnRequest $record): bool => RefundDueColumn::daysLeft($record) !== null),
            TextEntry::make('order')->label(__('admin.orders.number'))->state(static fn (ReturnRequest $record): string => (string) DB::table('orders')->where('id', $record->order_id)->value('order_number')),
            TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state, ReturnRequest $record): string => ReturnStatusLabel::for($state, app(ReturnHistory::class)->resolvedWithoutPickup($record->id))),
            TextEntry::make('reason_code')->label(__('admin.returns.reason'))->formatStateUsing(static fn (string $state): string => (string) __('customer.returns.reasons.'.$state)),
            TextEntry::make('contact_channel')->label(__('returns_admin.contact_channel'))->placeholder('—')->formatStateUsing(static fn (string $state): string => (string) __('returns.form.channels.'.$state)),
            TextEntry::make('measured_by_shop')->label(__('returns_admin.measured_by_shop'))
                ->visible(static fn (ReturnRequest $record): bool => $record->reason_code === 'wrong_size')
                ->state(static fn (ReturnRequest $record): string => (string) __(app(MeasuredByShop::class)->for($record->order_id) ? 'returns_admin.yes' : 'returns_admin.no')),
            TextEntry::make('measure_guarantee')->label(__('returns_admin.measure_guarantee'))->badge()
                ->color(static fn (?string $state): string => $state === MeasureGuarantee::COVERED ? 'success' : 'gray')
                ->state(static fn (ReturnRequest $record): ?string => app(MeasureGuarantee::class)->standing($record->id))
                ->formatStateUsing(static fn (string $state): string => (string) __('returns_admin.measure_guarantee_states.'.$state))
                ->visible(static fn (ReturnRequest $record): bool => app(MeasureGuarantee::class)->standing($record->id) !== null),
            TextEntry::make('refundable')->label(__('admin.returns.refundable'))->state(static fn (ReturnRequest $record): string => ReturnAmounts::due($record))->visible(static fn (): bool => (bool) Auth::user()?->can('view_prices')),
            TextEntry::make('customer_note')->label(__('customer.returns.description'))->columnSpanFull()->placeholder('—'),
        ]);
    }

    private static function photos(): Section
    {
        $addresses = static function (ReturnRequest $record): array {
            $actor = Auth::user();

            return app(ReturnPhotoShelf::class)->addresses($actor instanceof User ? $actor : null, $record);
        };

        return Section::make(__('order_ops.returns.photos'))->visible(static fn (ReturnRequest $record): bool => $addresses($record) !== [])->schema([
            RepeatableEntry::make('photo_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(50)
                ->state(static fn (ReturnRequest $record): array => array_map(static fn (string $url): array => ['photo' => $url], $addresses($record)))
                ->schema([
                    ImageEntry::make('photo')->hiddenLabel()->imageHeight(160)->checkFileExistence(false)
                        ->url(static fn (?string $state): ?string => $state)->openUrlInNewTab(),
                ]),
        ]);
    }

    private static function shipping(): Section
    {
        return Section::make(__('returns_admin.shipping_section'))->columns(3)->schema([
            TextEntry::make('return_shipping_code')->label(__('customer.returns.shipping_code'))->placeholder('—'),
            TextEntry::make('return_shipping_payer')->label(__('returns_admin.payer'))->placeholder('—')->formatStateUsing(static fn (string $state): string => (string) __('returns_admin.payers.'.$state)),
            TextEntry::make('refund_outbound_shipping')->label(__('returns_admin.refund_outbound'))->placeholder(__('returns_admin.not_decided'))
                ->state(static fn (ReturnRequest $record): ?string => match (true) {
                    $record->refund_outbound_shipping !== null => (string) __($record->refund_outbound_shipping ? 'returns_admin.yes' : 'returns_admin.no'),
                    app(ReturnShares::class)->completesFullWithdrawal((object) $record->getAttributes()) => (string) __('consumer_rights_admin.full_withdrawal_default'),
                    default => null,
                }),
            TextEntry::make('shipment_proof_reference')->label(__('consumer_rights_admin.proof_reference'))->placeholder('—'),
            TextEntry::make('shipment_proof_at')->label(__('consumer_rights_admin.proof_at'))->dateTime()->placeholder('—'),
            TextEntry::make('return_shipping_payer_note')->label(__('returns_admin.terms_note'))->placeholder('—')->columnSpanFull(),
        ]);
    }

    private static function account(): Section
    {
        return Section::make(__('returns_admin.account_section'))->columns(['default' => 1, 'md' => 2])
            ->visible(static fn (ReturnRequest $record): bool => (bool) Auth::user()?->can('process_refund') && $record->refund_account_iban_last4 !== null)
            ->schema([
                TextEntry::make('refund_account_name')->label(__('admin.returns.payee'))
                    ->helperText(static fn (ReturnRequest $record): ?string => app(RefundAccounts::class)->matchesOrder($record->order_id, (string) $record->refund_account_name) ? null : (string) __('returns_admin.payee_mismatch')),
                TextEntry::make('iban_masked')->label(__('admin.returns.iban'))->state(static fn (ReturnRequest $record): string => self::maskedIban($record)),
            ]);
    }

    private static function maskedIban(ReturnRequest $record): string
    {
        $iban = app(RefundAccounts::class)->iban($record->id);

        return $iban === null ? '**** '.$record->refund_account_iban_last4 : app(ReturnRefunds::class)->maskedForDisplay($iban);
    }

    private static function lines(): Section
    {
        return Section::make(__('customer.returns.lines'))->schema([
            RepeatableEntry::make('lines')->hiddenLabel()->contained(false)->columns(6)->maxItemsForProcessing(50)
                ->state(static fn (ReturnRequest $record): array => DB::table('return_items as ri')->join('order_items as oi', 'oi.id', '=', 'ri.order_item_id')->where('ri.return_id', $record->id)->orderBy('oi.line_no')
                    ->get(['oi.product_title_snapshot as name', 'oi.width_mm', 'oi.height_mm', 'ri.quantity', 'ri.inspection_result', 'ri.measured_width_mm', 'ri.measured_height_mm', 'ri.service_decision', 'ri.service_decision_note', 'ri.inspection_note', 'ri.inspected_width_mm', 'ri.inspected_height_mm'])
                    ->map(static fn (stdClass $row): array => [
                        'name' => (string) $row->name,
                        'quantity' => (int) $row->quantity,
                        'measured' => $row->measured_width_mm === null ? '—' : $row->measured_width_mm.' × '.$row->measured_height_mm.' mm ('.__('returns_admin.ordered_size').' '.$row->width_mm.' × '.$row->height_mm.' mm)',
                        'result' => $row->inspection_result === null ? '—' : (string) __('admin.returns.results.'.$row->inspection_result),
                        'inspected' => $row->inspected_width_mm === null ? '—' : $row->inspected_width_mm.' × '.$row->inspected_height_mm.' mm',
                        'line_note' => $row->inspection_note ?? '—',
                        'service' => $row->service_decision === null ? '—' : __('returns_admin.decisions.'.$row->service_decision).($row->service_decision_note === null ? '' : ': '.$row->service_decision_note),
                    ])->all())
                ->schema([
                    TextEntry::make('name')->label(__('admin.orders.product')),
                    TextEntry::make('quantity')->label(__('admin.orders.quantity')),
                    TextEntry::make('measured')->label(__('returns_admin.measured_size')),
                    TextEntry::make('result')->label(__('admin.returns.inspection')),
                    TextEntry::make('inspected')->label(__('returns_admin.inspected_size')),
                    TextEntry::make('line_note')->label(__('returns_admin.line_note')),
                    TextEntry::make('service')->label(__('returns_admin.service_decision')),
                ]),
        ]);
    }

    private static function history(): Section
    {
        return Section::make(__('returns_admin.history'))->schema([
            RepeatableEntry::make('history')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)
                ->state(static function (ReturnRequest $record): array {
                    $clock = app(ShopClock::class);
                    $steps = app(ReturnHistory::class)->of($record->id);
                    $names = User::query()->whereIn('id', array_filter(array_column($steps, 'actor_id')))->pluck('name', 'id');

                    return array_map(static fn (array $step): array => [
                        'at' => $clock->panelDateTime($step['at']),
                        'step' => ReturnStatusLabel::for($step['to'], $step['reason'] === 'resolved_without_pickup').' · '.__('returns_admin.reasons.'.$step['reason']),
                        'actor' => $step['actor_id'] === null ? (string) __('returns_admin.system') : (string) ($names[$step['actor_id']] ?? '—'),
                        'note' => $step['note'] ?? '—',
                    ], $steps);
                })
                ->schema([
                    TextEntry::make('at')->label(__('admin.stock.when')),
                    TextEntry::make('step')->label(__('admin_common.status')),
                    TextEntry::make('actor')->label(__('returns_admin.actor')),
                    TextEntry::make('note')->label(__('admin.orders.note')),
                ]),
        ]);
    }
}
