<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a customer sends goods back (`returns.reason_code`, IAD-01 to IAD-11). The one list every return and exchange rule reads:
 * a made-to-measure line is taken back for a defect only (IAD-01, IAD-02), and an exchange of a seller's fault is free (IAD-58).
 */
enum ReturnReason: string
{
    case Defective = 'defective';
    case DamagedInTransit = 'damaged_in_transit';
    case WrongItem = 'wrong_item';
    case WrongSize = 'wrong_size';
    case Withdrawal = 'withdrawal';

    /**
     * Reasons a made-to-measure line may be returned for: everything except the statutory withdrawal (which made-to-measure goods are exempt from).
     */
    public function isDefectReport(): bool
    {
        return $this !== self::Withdrawal;
    }

    /**
     * The seller's fault: a wrong size is read as the customer's choice, so its same-size replacement is not free (IAD-58).
     */
    public function isSellerFault(): bool
    {
        return in_array($this, [self::Defective, self::DamagedInTransit, self::WrongItem], true);
    }
}
