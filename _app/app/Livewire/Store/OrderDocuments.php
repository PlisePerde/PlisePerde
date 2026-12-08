<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Legal\LegalCopyArchive;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The stored copies of the legal texts an order accepted, for download from the order page (orders.md §3, SCO-13). The order id is
 * locked and the page that renders this list has already checked the order link or ownership; an acceptance of another order is
 * never served.
 */
final class OrderDocuments extends Component
{
    #[Locked]
    public int $orderId = 0;

    public ?string $failure = null;

    public function download(int $acceptanceId): ?StreamedResponse
    {
        $this->failure = null;
        $limits = app(RateLimits::class)->values('forms');
        $key = 'order-documents:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.order_page.too_many'), $key);

            return null;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);
        abort_unless(app(LegalCopyArchive::class)->belongsToOrder($acceptanceId, $this->orderId), 404);
        $copy = app(LegalCopyArchive::class)->pdf($acceptanceId);
        abort_unless($copy !== null, 404);

        return response()->streamDownload(static function () use ($copy): void {
            echo $copy['bytes'];
        }, $copy['name'], ['Content-Type' => 'application/pdf']);
    }

    public function render(): View
    {
        $documents = app(LegalCopyArchive::class)->listedForOrder($this->orderId);

        return view('livewire.store.order-documents', ['documents' => $documents]);
    }
}
