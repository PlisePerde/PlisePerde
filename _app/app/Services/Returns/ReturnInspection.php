<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Data\Inventory\MovementSource;
use App\Data\Returns\ReturnableLine;
use App\Enums\InventoryMovementReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Models\Material;
use App\Services\Inventory\InventoryLedger;
use Illuminate\Support\Facades\DB;

/**
 * Physical inspection of a returned line. Stock increases only here, only for a resellable result and only once per
 * line, as its own movement (docs: no stock without a separate physical receipt).
 */
final readonly class ReturnInspection
{
    public function __construct(private InventoryLedger $ledger, private ReturnReview $review, private ReturnPhotos $photos) {}

    /**
     * @param  string|null  $note  the note of the whole inspection, written to the status history
     * @param  string|null  $lineNote  what was seen on this line
     * @param  string|null  $temporaryPhoto  a file the upload field wrote into the returns temporary folder
     * @param  int|null  $widthMm  the size the inspector measured (P-04); width and height come together
     */
    public function inspectLine(string $returnPublicId, int $orderItemId, string $result, ?int $actorId = null, ?string $note = null, ?string $lineNote = null, ?string $temporaryPhoto = null, ?int $widthMm = null, ?int $heightMm = null): void
    {
        if (! in_array($result, ['resellable', 'defective', 'scrap'], true)) {
            throw ReturnRequestException::notAllowed('inspection', $result);
        }

        if (($widthMm === null) !== ($heightMm === null) || ($widthMm !== null && ($widthMm < 1 || $heightMm < 1))) {
            throw ReturnRequestException::inspectedSizeInvalid();
        }

        DB::transaction(function () use ($returnPublicId, $orderItemId, $result, $actorId, $lineNote, $temporaryPhoto, $widthMm, $heightMm): void {
            $return = DB::table('returns')->where('public_id', $returnPublicId)->lockForUpdate()->firstOrFail();

            $line = DB::table('return_items')->where('return_id', $return->id)->where('order_item_id', $orderItemId)->lockForUpdate()->firstOrFail();

            if ($line->inspection_result !== null) {
                return;
            }

            // A parcel whose withdrawal was refunded on proof of shipment is inspected when it arrives.
            $arrivesAfterRefund = $return->shipment_proof_at !== null && in_array($return->status, ['refund_pending', 'refunded', 'closed'], true);

            if ($return->status !== 'received' && ! $arrivesAfterRefund) {
                throw ReturnRequestException::notAllowed((string) $return->status, 'inspected');
            }

            if ($result === 'resellable' && ReturnableLine::isMadeToMeasure((string) DB::table('order_items')->where('id', $orderItemId)->value('item_kind'))) {
                throw ReturnRequestException::resellableNotAllowed();
            }

            $photo = $temporaryPhoto === null ? null : ($this->photos->store($returnPublicId, [$temporaryPhoto])[0] ?? null);
            $lineNote = $lineNote === null || trim($lineNote) === '' ? null : mb_substr(trim($lineNote), 0, 500);
            DB::table('return_items')->where('id', $line->id)->update(['inspection_result' => $result, 'inspected_at' => now(), 'inspected_by_user_id' => $actorId, 'inspection_note' => $lineNote, 'inspection_photo_path' => $photo, 'inspected_width_mm' => $widthMm, 'inspected_height_mm' => $heightMm]);

            if ($result === 'resellable') {
                $materialId = DB::table('order_items as oi')->join('product_variants as v', 'v.id', '=', 'oi.variant_id')->where('oi.id', $orderItemId)->value('v.material_id');

                if ($materialId !== null) {
                    $this->ledger->receive(Material::query()->findOrFail((int) $materialId), (int) $line->quantity, InventoryMovementReason::ReturnRestock, 'restock:return_item:'.$line->id, null, $actorId, originOrderItemId: $orderItemId, source: MovementSource::returnItem((int) $line->id));
                }
            }
        });

        $stillReceived = DB::table('returns')->where('public_id', $returnPublicId)->where('status', 'received')->exists();

        if ($stillReceived && ! DB::table('return_items as ri')->join('returns as r', 'r.id', '=', 'ri.return_id')->where('r.public_id', $returnPublicId)->whereNull('ri.inspection_result')->exists()) {
            $this->review->move($returnPublicId, 'inspected', $actorId, $note);
        }
    }
}
