<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderPaymentState;
use App\Enums\OrderStatus;
use App\Models\BankTransferPayment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaymentAttempt;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\NotificationTemplates;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Offers\OfferService;
use App\Settings\ContactSettings;
use App\Settings\PaymentSettings;
use App\ValueObjects\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Everything the order confirmation page shows besides the order itself (SPR-09), so the controller only checks who may see it.
 */
final readonly class OrderThanksPage
{
    public function __construct(
        private MoneyFormatter $formatter,
        private PaymentSettings $payments,
        private OrderLinks $links,
        private EcommerceEvents $events,
        private OfferService $offers,
        private OrderPageDetails $details,
        private CustomerOrderCancellation $cancellation,
        private OrderPageSummary $summary,
        private OrderPageStatus $status,
        private OrderPageHeadline $headline,
        private ContactSettings $contact,
        private WhatsAppChatLink $chat,
        private LineWithdrawalStates $withdrawalStates,
        private OrderTimelineSteps $timelineSteps,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function data(Order $order, Request $request, bool $owner): array
    {
        $thanksOffers = $this->offers->forOrder($order, app()->getLocale());
        $this->offers->recordImpressions(array_column($thanksOffers, 'id'), $request->session());

        $transfer = BankTransferPayment::query()->where('order_id', $order->id)->orderByDesc('id')->first();

        $state = $this->status->for($order);
        $payable = $order->status === OrderStatus::PendingPayment && $state['paymentState'] !== OrderPaymentState::Checking;
        $headline = $this->headline->for($order);
        $shipments = $this->details->shipments($order);
        // One parcel: its carrier and tracking sit under the timeline; several parcels are listed one by one in their own block.
        $parcel = count($shipments) === 1 ? $shipments[0] : null;
        $whatsappUrl = $this->chat->canOpen($this->contact->whatsapp_e164) ? $this->chat->to($this->contact->whatsapp_e164) : null;
        // While a payment result is still being checked no new payment path is offered (ODM-09).
        $cardPaymentUrl = $payable && $order->payment_method->isCard() ? $this->links->signedPage($order, 'card.payment') : null;

        return [
            'order' => $order,
            'headline' => $headline,
            // A refused card payment offers another card first and, through the chat, a bank transfer (error-empty-states.md §5).
            'cardDeclined' => $headline['key'] === 'payment_incomplete' && PaymentAttempt::query()->where('order_id', $order->id)->orderByDesc('attempt_no')->value('status') === 'failed',
            'whatsappUrl' => $whatsappUrl,
            'summary' => $this->summary->for($order),
            'state' => $state,
            'owner' => $owner,
            'offers' => $thanksOffers,
            'cancelOffered' => $this->cancellation->action($order) !== null,
            'timeline' => $this->details->timeline($order),
            // Only the masked address is printed: the page is reached by a link, and the full address stays in the mail.
            'confirmationEmail' => ($email = DB::table('order_contacts')->where('order_id', $order->id)->value('email')) === null ? null : NotificationTemplates::mask((string) $email),
            'timelineSteps' => $this->timelineSteps->for($order),
            'timelineParcel' => $parcel,
            'shipments' => $shipments,
            'partiallyShipped' => $this->details->partiallyShipped($order),
            'deliveredLinks' => $this->details->deliveredLinks($order, $owner),
            'reorderLinks' => $this->details->reorderLinks($order),
            'withdrawalExempt' => OrderItem::query()->where('order_id', $order->id)->where('is_withdrawal_exempt', true)->exists(),
            'withdrawalLines' => $this->withdrawalStates->of($order->id, app()->getLocale()),
            'analyticsEvent' => $this->events->purchase($order),
            'total' => $this->formatter->format(Money::ofMinor($order->total_minor, $order->currency_code, $order->currency_exponent), app()->getLocale()),
            'transfer' => $payable ? $transfer : null,
            'receiptWhatsApp' => $payable && $transfer !== null && $this->chat->canOpen($this->contact->whatsapp_e164)
                ? $this->chat->to($this->contact->whatsapp_e164, (string) __('order_page.transfer.whatsapp_message', ['number' => $order->order_number], $order->locale))
                : null,
            'hours' => $this->payments->bank_transfer_timeout_hours,
            'cardPaymentUrl' => $cardPaymentUrl,
            'declinedActions' => $cardPaymentUrl === null ? [] : $this->declinedActions($cardPaymentUrl, $whatsappUrl),
            'paymentDueAt' => $payable ? $order->payment_due_at?->toIso8601String() : null,
            // The promised day as a date: the delivery-estimate component writes it like every other delivery surface (MSF-26).
            'promisedOn' => ($promised = $order->getAttribute('promised_delivery_date')) === null ? null : Carbon::parse((string) $promised)->toDateString(),
            'deadline' => $transfer === null ? null : app(ShopClock::class)->deadline($transfer->expires_at),
            'deadlineAt' => $transfer?->expires_at->toIso8601String(),
        ];
    }

    /**
     * The ways out of a refused card payment: another card, then a bank transfer arranged through the chat.
     *
     * @return list<array{label: string, href: string, variant: string}>
     */
    private function declinedActions(string $cardPaymentUrl, ?string $whatsappUrl): array
    {
        $actions = [['label' => (string) __('order_states.retry'), 'href' => $cardPaymentUrl, 'variant' => 'primary']];

        if ($whatsappUrl !== null) {
            $actions[] = ['label' => (string) __('order_states.bank'), 'href' => $whatsappUrl, 'variant' => 'secondary'];
        }

        return $actions;
    }
}
