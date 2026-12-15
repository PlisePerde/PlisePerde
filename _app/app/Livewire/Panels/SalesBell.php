<?php

declare(strict_types=1);

namespace App\Livewire\Panels;

use App\Enums\BankTransferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\BankTransferPayment;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Rings in the admin top bar when a new order comes in and when a customer reports a bank transfer as paid. It reads the tables on a
 * short poll that keeps running in a background tab, so the sound never waits for the queued staff notification. A card order rings
 * once its payment went through, not while the buyer is still on the payment page. The page that opens is quiet: only what arrives
 * after it rings.
 */
final class SalesBell extends Component
{
    /** @var array{orders: array{count: int, last: int}, transfers: string} */
    #[Locked]
    public array $seen = ['orders' => ['count' => 0, 'last' => 0], 'transfers' => ''];

    public function mount(): void
    {
        $this->seen = $this->state();
    }

    public function check(): void
    {
        $this->skipRender();
        $now = $this->state();
        $newOrder = $now['orders']['count'] > $this->seen['orders']['count'] || $now['orders']['last'] > $this->seen['orders']['last'];
        $newTransfer = $now['transfers'] !== '' && $now['transfers'] > $this->seen['transfers'];

        if ($newOrder || $newTransfer) {
            $this->dispatch('sales-bell', marker: implode('|', [$now['orders']['last'], $now['orders']['count'], $now['transfers']]), kind: $newOrder ? 'order' : 'transfer');
        }

        $this->seen = $now;
    }

    public function render(): View
    {
        return view('livewire.panels.sales-bell', [
            'allowed' => $this->watchesOrders() || $this->watchesTransfers(),
            'seconds' => config()->integer('panel_limits.sales_bell.poll_seconds'),
        ]);
    }

    /**
     * @return array{orders: array{count: int, last: int}, transfers: string}
     */
    private function state(): array
    {
        return [
            'orders' => $this->watchesOrders() ? ['count' => $this->ringingOrders()->count(), 'last' => (int) $this->ringingOrders()->max('id')] : ['count' => 0, 'last' => 0],
            'transfers' => $this->watchesTransfers() ? $this->latestTransferReport() : '',
        ];
    }

    /**
     * Every order that counts as received: all but a card order whose payment has not gone through (still on the payment page or given up).
     *
     * @return Builder<Order>
     */
    private function ringingOrders(): Builder
    {
        $cards = array_values(array_map(static fn (PaymentMethod $method): string => $method->value, array_filter(PaymentMethod::cases(), static fn (PaymentMethod $method): bool => $method->isCard())));

        return Order::query()->where(static function (Builder $query) use ($cards): void {
            $query->whereNotIn('payment_method', $cards)
                ->orWhereNotIn('status', [OrderStatus::PendingPayment->value, OrderStatus::Cancelled->value]);
        });
    }

    /**
     * The newest report among the transfers waiting for review, as a sortable "time#id" text; empty when none waits.
     */
    private function latestTransferReport(): string
    {
        $latest = BankTransferPayment::query()->where('status', BankTransferStatus::TransferReceived->value)->whereNotNull('transfer_received_at')
            ->orderByDesc('transfer_received_at')->orderByDesc('id')->first(['id', 'transfer_received_at']);

        return $latest === null ? '' : $latest->transfer_received_at?->format('Y-m-d H:i:s').'#'.str_pad((string) $latest->id, 12, '0', STR_PAD_LEFT);
    }

    private function watchesOrders(): bool
    {
        return (bool) Auth::user()?->can('ViewAny:Order');
    }

    private function watchesTransfers(): bool
    {
        return (bool) Auth::user()?->can('ViewAny:BankTransferPayment');
    }
}
