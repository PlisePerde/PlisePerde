<?php

declare(strict_types=1);

namespace App\Services\Payments\Statements;

use App\Models\BankStatementLine;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Payments\BankTransferPayments;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Importing a bank export and deciding its movements (H-06, ODM-31a). A movement is approved only by a person, through the
 * same approval the bank transfer screen uses, and never for less than the order's amount.
 */
final readonly class BankStatements
{
    public function __construct(private BankStatementRows $rows, private BankStatementMatcher $matcher, private BankTransferPayments $transfers, private BaseCurrency $baseCurrency, private AuditLogger $audit) {}

    /**
     * What an import would do; nothing is written.
     *
     * @return array{errors: list<array{line: int, code: string}>, new: int, changed: int, same: int, skipped: int}
     */
    public function preview(string $path, string $extension): array
    {
        $read = $this->rows->read($path, $extension);
        $hashes = array_keys($this->hashed($read['movements']));
        $known = $hashes === [] ? 0 : DB::table('bank_statement_lines')->whereIn('line_hash', $hashes)->count();

        return ['errors' => $read['errors'], 'new' => count($hashes) - $known, 'changed' => 0, 'same' => $known, 'skipped' => $read['outgoing']];
    }

    /**
     * A file with one bad line writes nothing; a movement taken before is skipped.
     *
     * @return array{errors: list<array{line: int, code: string}>, written: int, skipped: int}
     */
    public function import(string $path, string $extension, User $actor): array
    {
        $read = $this->rows->read($path, $extension);

        if ($read['errors'] !== []) {
            return ['errors' => $read['errors'], 'written' => 0, 'skipped' => 0];
        }

        $currency = $this->baseCurrency->code();
        $now = now();
        $written = DB::transaction(function () use ($read, $currency, $actor, $now): int {
            $written = 0;

            foreach ($this->hashed($read['movements']) as $hash => $movement) {
                $written += DB::table('bank_statement_lines')->insertOrIgnore($movement + [
                    'public_id' => (string) Str::ulid(), 'line_hash' => $hash, 'currency_code' => $currency, 'status' => BankStatementLine::OPEN,
                    'imported_by_user_id' => $actor->id, 'imported_at' => $now,
                ]);
            }

            return $written;
        });

        $this->audit->record('payment', 'bank_statement_imported', 'Bank statement imported', ['written' => $written, 'outgoing_left_out' => $read['outgoing']], null, $actor);

        return ['errors' => [], 'written' => $written, 'skipped' => $read['outgoing']];
    }

    /**
     * Approves the transfer with this movement's amount and day.
     *
     * @return bool false when the movement or the transfer was decided meanwhile, or the money does not cover the order
     */
    public function approve(BankStatementLine $line, int $paymentId, string $note, User $actor): bool
    {
        $done = DB::transaction(function () use ($line, $paymentId, $note, $actor): bool {
            $locked = BankStatementLine::query()->lockForUpdate()->findOrFail($line->id);
            $candidate = array_first(array_filter($this->matcher->candidates($locked), static fn (array $row): bool => $row['payment_id'] === $paymentId)) ?? null;

            if ($locked->status !== BankStatementLine::OPEN || $candidate === null || $locked->amount_minor < $candidate['amount_minor']) {
                return false;
            }

            if (! $this->transfers->approve($paymentId, $actor->id, $note, $locked->amount_minor, $locked->booked_on->toDateString())) {
                return false;
            }

            $locked->update(['status' => BankStatementLine::MATCHED, 'bank_transfer_payment_id' => $paymentId, 'decided_by_user_id' => $actor->id, 'decided_at' => now()]);

            return true;
        });

        $this->matcher->forget();

        if ($done) {
            $this->audit->record('payment', 'bank_statement_matched', 'Bank movement matched', ['line' => $line->public_id, 'payment' => $paymentId], $line, $actor);
        }

        return $done;
    }

    /**
     * A movement that pays no order here (or was handled on the transfer screen) leaves the queue.
     */
    public function dismiss(BankStatementLine $line, User $actor): bool
    {
        $done = BankStatementLine::query()->whereKey($line->id)->where('status', BankStatementLine::OPEN)
            ->update(['status' => BankStatementLine::DISMISSED, 'decided_by_user_id' => $actor->id, 'decided_at' => now()]) === 1;

        if ($done) {
            $this->audit->record('payment', 'bank_statement_dismissed', 'Bank movement dismissed', ['line' => $line->public_id], $line, $actor);
        }

        return $done;
    }

    /**
     * Two identical movements of one file are two payments, so the position among its twins is part of the fingerprint.
     *
     * @param  list<array{booked_on: string, amount_minor: int, description: string, payer: string|null}>  $movements
     * @return array<string, array{booked_on: string, amount_minor: int, description: string, payer: string|null}>
     */
    private function hashed(array $movements): array
    {
        $seen = [];
        $hashed = [];

        foreach ($movements as $movement) {
            $text = implode('|', [$movement['booked_on'], $movement['amount_minor'], $movement['description'], (string) $movement['payer']]);
            $seen[$text] = ($seen[$text] ?? 0) + 1;
            $hashed[hash('sha256', $text.'|'.$seen[$text])] = $movement;
        }

        return $hashed;
    }
}
