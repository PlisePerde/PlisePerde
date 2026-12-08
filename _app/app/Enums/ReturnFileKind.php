<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What a private file of a return proves (`return_files.kind`): the customer's photos and reply photos (IAD-16), the carrier's
 * damage report of a destroyed parcel (§ Sınır Durumları) and the bank receipt of a manual refund (IAD-27).
 */
enum ReturnFileKind: string
{
    case Photo = 'photo';
    case ReplyPhoto = 'reply_photo';
    case DamageReport = 'damage_report';
    case RefundProof = 'refund_proof';

    /** Evidence kinds accept photos only; reports and receipts also accept PDF. */
    public function acceptsPdf(): bool
    {
        return $this === self::DamageReport || $this === self::RefundProof;
    }
}
