<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnFileKind;
use App\Enums\ReturnStatus;
use App\Exceptions\Returns\ReturnRequestException;
use App\Settings\ReturnSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * What the customer may do on their own request (§2 table): withdraw it, answer a question with a message and photos, and give
 * the bank account a bank-transfer or cash-on-delivery refund goes to (IAD-27, IAD-28). The caller has proved the request is
 * theirs (account owner or signed order link).
 */
final readonly class ReturnCustomerSteps
{
    /** The states in which a refund account may be given or corrected: approved until the money is sent. */
    private const array ACCOUNT_STATES = [ReturnStatus::Approved, ReturnStatus::AwaitingShipment, ReturnStatus::Received, ReturnStatus::Inspected, ReturnStatus::RefundPending];

    public function __construct(private ReturnReview $review, private ReturnFiles $files, private RefundAccounts $accounts, private ReturnSettings $settings, private ReturnShipmentProof $proof) {}

    public function mayCancel(stdClass $return): bool
    {
        return in_array(ReturnStatus::CancelledByCustomer, ReturnStatus::from((string) $return->status)->moves(), true);
    }

    public function mayReply(stdClass $return): bool
    {
        return $return->status === ReturnStatus::InfoRequested->value;
    }

    public function mayProveShipment(stdClass $return): bool
    {
        return $this->proof->mayRecord($return);
    }

    public function proveShipment(string $publicId, string $reference): void
    {
        $this->proof->record($publicId, $reference, null);
    }

    public function mayGiveAccount(stdClass $return): bool
    {
        return in_array(ReturnStatus::from((string) $return->status), self::ACCOUNT_STATES, true) && $this->accounts->isNeeded((int) $return->order_id) && ! DB::table('refunds')->where('return_id', $return->id)->exists();
    }

    public function cancel(string $publicId, ?int $userId): void
    {
        $this->review->move($publicId, ReturnStatus::CancelledByCustomer->value, $userId);
    }

    /**
     * The answer to an information request; it puts the request back under review.
     *
     * @param  list<string>  $temporaryPhotoPaths
     */
    public function reply(string $publicId, string $message, array $temporaryPhotoPaths, ?int $userId): void
    {
        $return = $this->find($publicId);

        if (! $this->mayReply($return) || trim($message) === '') {
            throw ReturnRequestException::notAllowed((string) $return->status, ReturnStatus::UnderReview->value);
        }

        if (DB::table('return_files')->where('return_id', $return->id)->whereIn('kind', [ReturnFileKind::Photo->value, ReturnFileKind::ReplyPhoto->value])->count() + count($temporaryPhotoPaths) > $this->settings->max_photos) {
            throw ReturnRequestException::tooManyPhotos($this->settings->max_photos);
        }

        $this->files->attach($publicId, ReturnFileKind::ReplyPhoto, $temporaryPhotoPaths, $userId);
        $this->review->move($publicId, ReturnStatus::UnderReview->value, $userId, mb_substr(trim($message), 0, 2000));
    }

    public function giveAccount(string $publicId, string $iban, string $holder): void
    {
        $return = $this->find($publicId);

        if (! $this->mayGiveAccount($return)) {
            throw ReturnRequestException::notAllowed((string) $return->status, 'refund_account');
        }

        $this->accounts->store((int) $return->id, $iban, $holder);
    }

    private function find(string $publicId): stdClass
    {
        return DB::table('returns')->where('public_id', $publicId)->firstOrFail();
    }
}
