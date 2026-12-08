<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Exceptions\Payments\PaymentNotAllowedException;
use App\Models\Order;
use App\Rules\SafeUpload;
use App\Services\Payments\BankTransferReceipts;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * "I made the payment" and the receipt upload on the order page (ODM-30). The order id is locked, so the browser cannot point the
 * actions at another order; the page that renders this form has already checked the order link or ownership. The shared `forms`
 * limiter slows floods and the upload is checked by the upload rule and again by its real content in the service.
 */
final class BankTransferReceiptForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $orderId = 0;

    public mixed $receipt = null;

    public ?string $failure = null;

    public bool $saved = false;

    public function declarePaid(): void
    {
        $this->attempt(fn () => app(BankTransferReceipts::class)->declarePaid($this->order()));
    }

    public function submitReceipt(): void
    {
        $this->validate(['receipt' => ['required', new SafeUpload]]);
        $file = $this->receipt;

        if (! $file instanceof UploadedFile) {
            return;
        }

        $this->attempt(fn () => app(BankTransferReceipts::class)->upload($this->order(), $file, 'storefront', Auth::id() === null ? null : (int) Auth::id()));
        $this->reset('receipt');
    }

    public function render(): View
    {
        $payment = app(BankTransferReceipts::class)->latestState($this->orderId);

        return view('livewire.store.bank-transfer-receipt-form', [
            'status' => $payment['status'] ?? null,
            'decisionNote' => $payment['decision_note'] ?? null,
        ]);
    }

    private function order(): Order
    {
        return Order::findOrFail($this->orderId);
    }

    private function attempt(callable $operation): void
    {
        $this->failure = null;
        $limits = app(RateLimits::class)->values('forms');
        $key = 'bank-receipt:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('receipts.store.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        try {
            $operation();
            $this->saved = true;
        } catch (PaymentNotAllowedException) {
            $this->failure = (string) __('receipts.store.refused');
        }
    }
}
