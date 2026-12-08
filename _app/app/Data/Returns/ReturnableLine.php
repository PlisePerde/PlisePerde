<?php

declare(strict_types=1);

namespace App\Data\Returns;

use App\Enums\ProductType;
use App\Enums\ReturnReason;

/**
 * One goods line of an order as a return sees it: how many pieces are still free to return and which reasons it accepts.
 */
final readonly class ReturnableLine
{
    public function __construct(
        public int $itemId,
        public int $lineNo,
        public string $title,
        public int $ordered,
        public int $available,
        public bool $madeToMeasure,
        public bool $withdrawalExempt,
        public bool $hasOpenRequest,
        public ?int $widthMm,
        public ?int $heightMm,
        public ?int $toleranceMm,
    ) {}

    /**
     * The line's own rule (IAD-01 to IAD-04, IAD-07): made to measure and withdrawal-exempt lines never take a withdrawal;
     * a wrong size can only be reported for goods that were made to the ordered size (reason table §1).
     */
    public function accepts(ReturnReason $reason): bool
    {
        return match ($reason) {
            ReturnReason::Withdrawal => ! $this->madeToMeasure && ! $this->withdrawalExempt,
            ReturnReason::WrongSize => $this->madeToMeasure,
            default => true,
        };
    }

    public static function isMadeToMeasure(string $itemKind): bool
    {
        return $itemKind === ProductType::MadeToMeasure->value;
    }

    /**
     * Why the line cannot be chosen for this reason (a `returns.blocked.*` key), or null when it can (IAD-07).
     */
    public function blockedReason(ReturnReason $reason): ?string
    {
        return match (true) {
            $this->hasOpenRequest => 'open_request',
            $this->available < 1 => 'nothing_left',
            ! $this->accepts($reason) && $reason === ReturnReason::Withdrawal => 'withdrawal_exempt',
            ! $this->accepts($reason) => 'not_made_to_measure',
            default => null,
        };
    }
}
