<?php

declare(strict_types=1);

namespace App\Actions\Returns;

use App\Data\Returns\ReturnableLine;
use App\Enums\OrderStatus;
use App\Enums\ReturnContactChannel;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Enums\ReturnTransitionReason;
use App\Enums\ShipmentStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Order;
use App\Services\Outbox\Outbox;
use App\Services\Returns\MeasuredByShop;
use App\Services\Returns\ReturnEligibility;
use App\Services\Returns\ReturnHistory;
use App\Services\Services\DisputedInstallation;
use App\Settings\ReturnSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a return request. One class serves the order page panel and /iadeler/ (IAD-13, IAD-14). Each line follows its own rule
 * (IAD-01, IAD-02, IAD-07, reason table §1): made to measure takes defect reasons only; the pieces left to return come from the
 * delivered pieces less what other requests hold (IAD-15, IAD-19). A withdrawal needs no explanation (IAD-03); a wrong size
 * needs the measured size and must fall outside the product tolerance unless the shop's own team measured it (IAD-08, IAD-09).
 * The customer gets a written confirmation that the notice arrived (MSF-14): the `return_status` e-mail of a new request.
 */
final readonly class CreateReturnRequest
{
    public const string STATUS_TOPIC = 'return.status_changed';

    public function __construct(private ReturnSettings $settings, private ReturnEligibility $eligibility, private ReturnHistory $history, private Outbox $outbox, private MeasuredByShop $measuredByShop, private DisputedInstallation $disputes) {}

    /**
     * @param  array<int, int>  $quantities  order_item_id => quantity to return
     * @param  array<int, array{width_mm: int, height_mm: int}>  $measurements  order_item_id => size the customer measured (wrong size only)
     * @return string public id of the request
     */
    public function handle(Order $order, string $reasonCode, array $quantities, string $description, int $photoCount, ?int $userId = null, ?string $contactChannel = null, array $measurements = []): string
    {
        $this->assertOwner($order, $userId);
        $reason = ReturnReason::tryFrom($reasonCode) ?? throw ReturnRequestException::notAllowed('reason', $reasonCode);
        $this->assertContent($reason, $description, $photoCount, $quantities);
        $channel = $contactChannel === null || $contactChannel === '' ? null : (ReturnContactChannel::tryFrom($contactChannel) ?? throw ReturnRequestException::notAllowed('contact_channel', $contactChannel))->value;

        return DB::transaction(function () use ($order, $reason, $quantities, $description, $userId, $channel, $measurements): string {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            $delivered = in_array($locked->status, [OrderStatus::Delivered, OrderStatus::Completed], true);
            // A refused installation (a damaged product, say) opens a return for the shop's fault before any delivery.
            $disputed = ! $delivered && $reason->isSellerFault() && $this->disputes->exists($locked->id);

            if (! $delivered && ! $disputed) {
                throw ReturnRequestException::orderNotDelivered();
            }

            $deliveredAt = DB::table('shipments')->where('order_id', $locked->id)->where('status', ShipmentStatus::Delivered->value)->max('delivered_at')
                ?? DB::table('order_status_history')->where('order_id', $locked->id)->where('to_status', OrderStatus::Delivered->value)->max('occurred_at');
            // Nothing has been delivered yet in a dispute, so no window can have passed.
            $isLate = ! $disputed && $this->checkWindows($reason, $deliveredAt === null ? null : (string) $deliveredAt);
            $lines = $this->eligibility->lines($locked);
            $sizes = [];

            foreach ($quantities as $itemId => $quantity) {
                $line = $lines[$itemId] ?? throw ReturnRequestException::quantityNotAvailable($itemId);
                $this->assertLine($line, $quantity, $reason);

                if ($reason === ReturnReason::WrongSize) {
                    $sizes[$itemId] = $this->measuredSize($locked, $line, $measurements[$itemId] ?? null);
                }
            }

            $publicId = Str::upper((string) Str::ulid());
            $returnId = (int) DB::table('returns')->insertGetId([
                'public_id' => $publicId, 'order_id' => $locked->id, 'user_id' => $userId, 'status' => ReturnStatus::Requested->value, 'reason_code' => $reason->value,
                'customer_note' => trim($description) === '' ? null : trim($description), 'is_late' => $isLate, 'contact_channel' => $channel,
                // The legal default (Q-105, ADR-0029): the customer carries a withdrawal back, the shop everything that is its fault; staff may change it with a reason (IAD-46, IAD-47).
                'return_shipping_payer' => $reason === ReturnReason::Withdrawal ? 'customer' : 'seller',
                'requested_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            foreach ($quantities as $itemId => $quantity) {
                DB::table('return_items')->insert(['return_id' => $returnId, 'order_id' => $locked->id, 'order_item_id' => $itemId, 'quantity' => $quantity, 'measured_width_mm' => $sizes[$itemId]['width_mm'] ?? null, 'measured_height_mm' => $sizes[$itemId]['height_mm'] ?? null]);
            }

            $this->history->record($returnId, null, ReturnStatus::Requested, ReturnTransitionReason::Opened, $userId, null);
            $this->outbox->publish(self::STATUS_TOPIC, 'return:'.$publicId, ['v' => 1, 'return_public_id' => $publicId, 'to' => ReturnStatus::Requested->value], 0);

            return $publicId;
        });
    }

    /**
     * A request is opened by the order owner only (a guest order has no owner, so only an anonymous caller matches it); the action checks it so no caller can forget (IAD-13).
     */
    private function assertOwner(Order $order, ?int $userId): void
    {
        if ($order->user_id !== $userId) {
            throw ReturnRequestException::notYourOrder();
        }
    }

    /**
     * @param  array<int, int>  $quantities
     */
    private function assertContent(ReturnReason $reason, string $description, int $photoCount, array $quantities): void
    {
        if ($quantities === []) {
            throw ReturnRequestException::noItems();
        }

        // A withdrawal is accepted without any explanation (IAD-03); every defect report needs one (IAD-18).
        if ($reason !== ReturnReason::Withdrawal && mb_strlen(trim($description)) < $this->settings->min_description_chars) {
            throw ReturnRequestException::descriptionTooShort($this->settings->min_description_chars);
        }

        if ($reason !== ReturnReason::Withdrawal && $photoCount < 1) {
            throw ReturnRequestException::photoRequired();
        }

        if ($photoCount > $this->settings->max_photos) {
            throw ReturnRequestException::tooManyPhotos($this->settings->max_photos);
        }
    }

    /**
     * Withdrawal has a hard window from delivery; defect reports past their window are accepted but flagged late (IAD-10, IAD-11); so is a request whose delivery date is unknown.
     */
    private function checkWindows(ReturnReason $reason, ?string $deliveredAt): bool
    {
        $days = $reason === ReturnReason::Withdrawal ? ($this->settings->withdrawal_days ?? config()->integer('legal.periods.minimum_withdrawal_days')) : $this->settings->defect_report_days;

        if ($days === null) {
            return false;
        }

        // No recorded delivery date (old data): the window cannot be computed, so staff read the request instead of the system refusing it.
        if ($deliveredAt === null) {
            return true;
        }

        $expired = now()->greaterThan(CarbonImmutable::parse($deliveredAt, 'UTC')->addDays($days));

        if ($reason === ReturnReason::Withdrawal && $expired) {
            throw ReturnRequestException::windowClosed();
        }

        return $expired;
    }

    private function assertLine(ReturnableLine $line, int $quantity, ReturnReason $reason): void
    {
        if (! $line->accepts($reason)) {
            throw $reason === ReturnReason::Withdrawal ? ReturnRequestException::withdrawalNotAllowed($line->itemId) : ReturnRequestException::reasonNotForLine($line->itemId);
        }

        if ($line->hasOpenRequest) {
            throw ReturnRequestException::openRequestExists($line->itemId);
        }

        if ($quantity < 1 || $quantity > $line->available) {
            throw ReturnRequestException::quantityNotAvailable($line->itemId);
        }
    }

    /**
     * A wrong size is a production fault: the measured size must be given and differ from the ordered one by more than the
     * product tolerance (IAD-08). When the shop's own team took the measurements, the shop is responsible and the report is
     * accepted whatever the difference (IAD-09).
     *
     * @param  array{width_mm: int, height_mm: int}|null  $measured
     * @return array{width_mm: int, height_mm: int}
     */
    private function measuredSize(Order $order, ReturnableLine $line, ?array $measured): array
    {
        if ($measured === null || $measured['width_mm'] < 1 || $measured['height_mm'] < 1) {
            throw ReturnRequestException::measurementRequired($line->itemId);
        }

        if ($line->toleranceMm !== null && $line->widthMm !== null && $line->heightMm !== null && ! $this->measuredByShop->for($order->id)
            && abs($measured['width_mm'] - $line->widthMm) <= $line->toleranceMm && abs($measured['height_mm'] - $line->heightMm) <= $line->toleranceMm) {
            throw ReturnRequestException::withinTolerance($line->toleranceMm);
        }

        return $measured;
    }
}
