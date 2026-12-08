<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Data\Documents\StoredDocument;
use App\Enums\OrderStatus;
use App\Exceptions\Documents\MissingDocumentTranslationException;
use App\Livewire\Concerns\GuardsOrderPanel;
use App\Models\User;
use App\Services\Documents\MemberDocuments;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The customer documents on the order page (IAD-66, documents.md §5): the order confirmation, the warranty certificate and the
 * delivery receipt, each the stored file (DOK-30), also for a guest on the signed order link.
 */
final class OrderDocumentsPanel extends Component
{
    use GuardsOrderPanel;

    public function downloadConfirmation(): ?StreamedResponse
    {
        return $this->send(fn () => app(MemberDocuments::class)->confirmation($this->order(), $this->viewer()));
    }

    public function downloadWarranty(): ?StreamedResponse
    {
        return $this->send(fn () => app(MemberDocuments::class)->warranty($this->order(), $this->viewer()));
    }

    public function downloadDeliveryReceipt(): ?StreamedResponse
    {
        return $this->send(fn () => app(MemberDocuments::class)->deliveryReceipt($this->order(), $this->viewer()));
    }

    public function render(): View
    {
        $order = $this->order();

        return view('livewire.store.order-documents-panel', [
            'delivered' => in_array($order->status->value, OrderStatus::receivedValues(), true) && app(MemberDocuments::class)->hasWarranty($order),
            'hasReceipt' => app(MemberDocuments::class)->hasDeliveryReceipt($order),
        ]);
    }

    private function viewer(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    /**
     * @param  callable(): ?StoredDocument  $make
     */
    private function send(callable $make): ?StreamedResponse
    {
        if ($this->throttled('order-document')) {
            return null;
        }

        try {
            $document = $make();
        } catch (MissingDocumentTranslationException $exception) {
            report($exception);
            $document = null;
        }

        if (! $document instanceof StoredDocument) {
            $this->fail((string) __('returns.documents.unavailable'));

            return null;
        }

        return response()->streamDownload(static function () use ($document): void {
            echo $document->bytes;
        }, $document->fileName, ['Content-Type' => 'application/pdf']);
    }
}
