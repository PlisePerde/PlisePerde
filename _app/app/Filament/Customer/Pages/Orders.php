<?php

declare(strict_types=1);

namespace App\Filament\Customer\Pages;

use App\Data\Documents\StoredDocument;
use App\Enums\CustomerNavigationGroup;
use App\Enums\OrderStatus;
use App\Exceptions\Documents\DocumentTamperedException;
use App\Exceptions\Documents\MissingDocumentTranslationException;
use App\Filament\Customer\Concerns\ConfiguresListTable;
use App\Filament\Customer\Concerns\HasLocalizedSlug;
use App\Models\Order;
use App\Models\User;
use App\Services\Documents\MemberDocuments;
use App\Services\Localization\MoneyFormatter;
use App\Services\Routing\SiteUrl;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use App\ValueObjects\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * The member's own orders at /siparisler/ (CP-02). The query is scoped to the signed-in user, so another member's
 * order can never appear; each row opens the single order page (/siparis/{public_id}/, ADR-0146), which checks ownership again.
 */
final class Orders extends Page implements HasTable
{
    use ConfiguresListTable;
    use HasLocalizedSlug;

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    #[\Override]
    protected static string|UnitEnum|null $navigationGroup = CustomerNavigationGroup::Shopping;

    #[\Override]
    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('customer.orders.title');
    }

    public function getTitle(): string
    {
        return __('customer.orders.title');
    }

    public function table(Table $table): Table
    {
        $formatter = app(MoneyFormatter::class);

        return $this->withEmptyState(
            $table
                ->query(static fn (): Builder => Order::query()->withDeliveryReceiptFlag()->where('user_id', Auth::id())->orderByDesc('id'))
                ->columns([
                    TextColumn::make('order_number')->label(__('customer.orders.number'))->searchable(),
                    TextColumn::make('created_at')->label(__('customer.orders.date'))->sortable()
                        ->state(static fn (Order $record): string => $record->created_at?->timezone(app(GeneralSettings::class)->timezone)->settings(['locale' => app()->getLocale()])->isoFormat('LL') ?? ''),
                    TextColumn::make('status')->label(__('customer.orders.status'))->badge()
                        ->formatStateUsing(static fn (OrderStatus|string $state): string => (string) __('order_statuses.'.($state instanceof OrderStatus ? $state->value : $state))),
                    TextColumn::make('total_minor')->label(__('customer.orders.total'))
                        ->state(static fn (Order $record): string => $formatter->format(Money::ofMinor($record->total_minor, $record->currency_code, $record->currency_exponent), app()->getLocale())),
                ])
                ->filters([
                    SelectFilter::make('status')->label(__('customer_identity.orders.status_filter'))
                        ->options(static fn (): array => collect(OrderStatus::cases())->mapWithKeys(static fn (OrderStatus $status): array => [$status->value => (string) __('order_statuses.'.$status->value)])->all()),
                ])
                ->recordActions([
                    Action::make('view')->label(__('customer.orders.view'))->icon(Heroicon::OutlinedEye)
                        ->url(static fn (Order $record): string => SiteUrl::onRequest(app(StorePages::class)->pathWithId('order.thanks', $record->public_id, $record->locale))),
                    Action::make('confirmation')->label(__('customer_extra.orders.confirmation'))->icon(Heroicon::OutlinedDocumentText)
                        ->action(fn (Order $record): ?StreamedResponse => $this->downloadConfirmation($record->public_id)),
                    Action::make('deliveryReceipt')->label(__('customer_extra.orders.delivery_receipt'))->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->visible(static fn (Order $record): bool => app(MemberDocuments::class)->hasDeliveryReceipt($record))
                        ->action(fn (Order $record): ?StreamedResponse => $this->downloadDeliveryReceipt($record->public_id)),
                    Action::make('warranty')->label(__('customer.orders.warranty'))->icon(Heroicon::OutlinedShieldCheck)
                        ->visible(static fn (Order $record): bool => in_array($record->status->value, OrderStatus::receivedValues(), true) && app(MemberDocuments::class)->hasWarranty($record))
                        ->action(fn (Order $record): ?StreamedResponse => $this->downloadWarranty($record->public_id)),
                ]),
            __('customer.orders.empty'),
            url('/'),
            __('customer.empty_actions.start_shopping'),
        );
    }

    /**
     * The member's own warranty certificate; other people's orders and undelivered orders give nothing (IAD-66).
     */
    public function downloadWarranty(string $publicId): ?StreamedResponse
    {
        return $this->send(fn (): ?StoredDocument => app(MemberDocuments::class)->warranty($this->ownOrder($publicId), $this->member()), __('customer.orders.no_warranty'));
    }

    /**
     * The stored order confirmation, the same file the "order received" e-mail carried (DOK-30).
     */
    public function downloadConfirmation(string $publicId): ?StreamedResponse
    {
        return $this->send(fn (): StoredDocument => app(MemberDocuments::class)->confirmation($this->ownOrder($publicId), $this->member()), __('customer_extra.orders.document_unavailable'));
    }

    public function downloadDeliveryReceipt(string $publicId): ?StreamedResponse
    {
        return $this->send(fn (): ?StoredDocument => app(MemberDocuments::class)->deliveryReceipt($this->ownOrder($publicId), $this->member()), __('customer_extra.orders.document_unavailable'));
    }

    private function ownOrder(string $publicId): Order
    {
        $order = Order::query()->where('public_id', $publicId)->where('user_id', Auth::id())->first();
        abort_unless($order instanceof Order, 404);

        return $order;
    }

    private function member(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /**
     * A document that cannot be made (a missing translation, DOK-11) or read back (storage trouble, a tampered file) shows the
     * "not available" notice instead of a server error; the cause is reported. Ownership failures (404/403) still propagate.
     *
     * @param  callable(): ?StoredDocument  $make
     */
    private function send(callable $make, string $unavailable): ?StreamedResponse
    {
        try {
            $document = $make();
        } catch (MissingDocumentTranslationException|DocumentTamperedException|FilesystemException $exception) {
            report($exception);
            $document = null;
        }

        if (! $document instanceof StoredDocument) {
            Notification::make()->title($unavailable)->warning()->send();

            return null;
        }

        return response()->streamDownload(static function () use ($document): void {
            echo $document->bytes;
        }, $document->fileName, ['Content-Type' => 'application/pdf']);
    }

    protected static function addressKey(): string
    {
        return 'orders';
    }
}
