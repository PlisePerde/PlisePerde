<?php

declare(strict_types=1);

namespace App\Services\Payments\Statements;

use App\Enums\BankTransferStatus;
use App\Models\BankStatementLine;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Which open bank transfer a movement most likely pays. The order number in the description is the strong clue; an equal
 * amount alone counts only while exactly one open transfer has it. It only suggests: a person approves.
 */
final class BankStatementMatcher
{
    public const string REFERENCE_AND_AMOUNT = 'reference_amount';

    public const string REFERENCE = 'reference';

    public const string AMOUNT = 'amount';

    private const array OPEN = [BankTransferStatus::AwaitingTransfer, BankTransferStatus::TransferReceived];

    /** @var list<stdClass>|null read once for a whole list */
    private ?array $transfers = null;

    /**
     * @return list<array{payment_id: int, order_number: string, amount_minor: int, strength: string}> the strongest first
     */
    public function candidates(BankStatementLine $line): array
    {
        $description = $this->upper($line->description);
        $referenced = [];
        $sameAmount = [];

        foreach ($this->open() as $transfer) {
            if ($transfer->currency_code !== $line->currency_code) {
                continue;
            }

            $equal = (int) $transfer->amount_minor === $line->amount_minor;
            $found = ['payment_id' => (int) $transfer->id, 'order_number' => (string) $transfer->order_number, 'amount_minor' => (int) $transfer->amount_minor];

            if (preg_match($this->referencePattern((string) $transfer->order_number), $description) === 1) {
                $referenced[] = $found + ['strength' => $equal ? self::REFERENCE_AND_AMOUNT : self::REFERENCE];
            } elseif ($equal) {
                $sameAmount[] = $found + ['strength' => self::AMOUNT];
            }
        }

        if ($referenced !== []) {
            usort($referenced, static fn (array $a, array $b): int => ($b['strength'] === self::REFERENCE_AND_AMOUNT) <=> ($a['strength'] === self::REFERENCE_AND_AMOUNT));

            return $referenced;
        }

        return count($sameAmount) === 1 ? $sameAmount : [];
    }

    public function forget(): void
    {
        $this->transfers = null;
    }

    /**
     * @return list<stdClass>
     */
    private function open(): array
    {
        return $this->transfers ??= array_values(DB::table('bank_transfer_payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
            ->whereIn('p.status', array_map(static fn (BankTransferStatus $status): string => $status->value, self::OPEN))
            ->orderBy('p.id')->get(['p.id', 'p.amount_minor', 'p.currency_code', 'o.order_number'])->all());
    }

    /**
     * Where the number stands on its own in a statement text, separators optional: "PP-2026-1" must not be found inside
     * "PP-2026-12" (the sequence has no zero padding), and extra leading zeros typed by a customer are tolerated.
     */
    private function referencePattern(string $orderNumber): string
    {
        $parts = explode('-', $this->upper($orderNumber));

        if (count($parts) !== 3) {
            return '/(?<![A-Z0-9])'.preg_quote(implode('', $parts), '/').'(?![A-Z0-9])/';
        }

        return '/(?<![A-Z0-9])'.preg_quote($parts[0], '/').'[^A-Z0-9]*'.preg_quote($parts[1], '/').'[^A-Z0-9]*0*'.preg_quote($parts[2], '/').'(?![0-9])/';
    }

    /**
     * Order numbers are ASCII; Turkish case rules do not apply.
     */
    private function upper(string $text): string
    {
        return strtr($text, 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');
    }
}
