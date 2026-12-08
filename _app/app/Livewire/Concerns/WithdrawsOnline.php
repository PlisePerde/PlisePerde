<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Actions\Returns\SubmitReturnRequest;
use App\Data\Returns\ReturnableLine;
use App\Data\Returns\ReturnSubmission;
use App\Enums\ReturnReason;
use App\Exceptions\Returns\ReturnRequestException;
use App\Services\Returns\ReturnEligibility;
use App\Settings\ReturnSettings;

/**
 * The online withdrawal function (H-01, Directive (EU) 2023/2673): a clearly labelled button opens a statement that names
 * the pieces, and a second button confirms it. It sends the same request as the return form, so the same rules apply and
 * the same acknowledgement is mailed.
 */
trait WithdrawsOnline
{
    /** 0 closed, 1 choosing the pieces, 2 confirming. */
    public int $withdrawalStep = 0;

    /** @var array<int|string, mixed> order item id => pieces withdrawn from */
    public array $withdrawalPieces = [];

    public function startWithdrawal(): void
    {
        $this->withdrawalPieces = array_map(static fn (ReturnableLine $line): string => (string) $line->available, $this->withdrawableLines());
        $this->withdrawalStep = $this->withdrawalPieces === [] ? 0 : 1;
        $this->open = false;
    }

    public function reviewWithdrawal(): void
    {
        if ($this->chosenPieces() === []) {
            $this->fail((string) __('returns.form.select_line'));

            return;
        }

        $this->message = null;
        $this->withdrawalStep = 2;
    }

    public function closeWithdrawal(): void
    {
        $this->reset('withdrawalStep', 'withdrawalPieces');
    }

    public function confirmWithdrawal(): void
    {
        $pieces = $this->chosenPieces();

        if ($this->withdrawalStep !== 2 || $pieces === [] || $this->throttled('order-return')) {
            return;
        }

        $order = $this->order();

        try {
            app(SubmitReturnRequest::class)->handle($order, ReturnSubmission::fromInput(ReturnReason::Withdrawal->value, $pieces, '', [], '', [], []), $order->user_id);
        } catch (ReturnRequestException $exception) {
            $this->fail($exception->userMessage());

            return;
        }

        $this->closeWithdrawal();
        $this->succeed((string) __('withdrawal.sent'));
    }

    /**
     * @return array<int, ReturnableLine> the lines that may be withdrawn from now, by order item id
     */
    private function withdrawableLines(): array
    {
        if (! app(ReturnSettings::class)->online_withdrawal_enabled) {
            return [];
        }

        return array_filter(app(ReturnEligibility::class)->lines($this->order()), static fn (ReturnableLine $line): bool => $line->blockedReason(ReturnReason::Withdrawal) === null);
    }

    /**
     * @return array<int, string> only pieces of lines that may be withdrawn from, within what is left
     */
    private function chosenPieces(): array
    {
        $chosen = [];

        foreach ($this->withdrawableLines() as $itemId => $line) {
            $pieces = min($line->available, max(0, (int) (is_scalar($this->withdrawalPieces[$itemId] ?? null) ? $this->withdrawalPieces[$itemId] : 0)));

            if ($pieces > 0) {
                $chosen[$itemId] = (string) $pieces;
            }
        }

        return $chosen;
    }
}
