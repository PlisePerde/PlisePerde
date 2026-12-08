<?php

declare(strict_types=1);

namespace App\Services\Dealers;

use App\Contracts\ResetLinkSender;
use App\Exceptions\Customers\ContactEmailConflictException;
use App\Exceptions\Dealers\DealerApplicationException;
use App\Mail\DealerApplicationMail;
use App\Models\CustomerGroup;
use App\Models\DealerApplication;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Customers\ContactCustomers;
use App\Services\Customers\CustomerGroups;
use App\Services\Identity\DealerCode;
use App\Services\Messaging\MessageKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * What staff decide on a dealer application (B2B-50, B2B-51): approving opens the applicant's account when there is none and
 * puts it into the dealer group through the one assignment service (dealer number, audit, cart repricing); rejecting keeps a
 * note. A decision is made once. A new account sets its own password through a reset link (MUS-91).
 */
final readonly class DealerApplicationDesk
{
    public const int INTERNAL_NOTE_LENGTH = 2000;

    public function __construct(private AuditLogger $audit, private CustomerGroups $groups, private ContactCustomers $contacts, private ResetLinkSender $resetLinks, private DealerCode $dealerCodes) {}

    /**
     * @throws DealerApplicationException
     */
    public function approve(DealerApplication $application, User $actor): User
    {
        $group = CustomerGroup::query()->where('is_dealer_group', true)->where('is_active', true)->first();

        if (! $group instanceof CustomerGroup) {
            throw DealerApplicationException::noDealerGroup();
        }

        $customer = DB::transaction(function () use ($application, $group, $actor): User {
            // Two staff members deciding at once: the one that gets the row lock first wins, the other sees it decided.
            $locked = DealerApplication::query()->lockForUpdate()->findOrFail($application->id);

            if (! $locked->isOpen()) {
                throw DealerApplicationException::alreadyDecided();
            }

            try {
                $customer = $this->contacts->forContact($locked->contact_name, $locked->company_name, $locked->email, $locked->phone, $locked->locale);
            } catch (ContactEmailConflictException) {
                throw DealerApplicationException::emailConflict();
            }
            $this->groups->assign($customer, $group, $actor);
            $locked->update(['status' => 'approved', 'customer_user_id' => $customer->id, 'decided_by_user_id' => $actor->id, 'decided_at' => now()]);

            return $customer;
        });

        $application->refresh();

        if ($customer->wasRecentlyCreated) {
            $this->resetLinks->send($customer);
        }

        $this->audit->record('dealers', 'application_approved', 'Dealer application approved', ['application' => $application->public_id, 'group_id' => $group->id], $application, $actor);
        $number = User::query()->whereKey($customer->id)->value('dealer_number');
        $this->notify($application, 'approved', dealerCode: $number === null ? null : $this->dealerCodes->format((int) $number));

        return $customer;
    }

    /**
     * @throws DealerApplicationException
     */
    public function reject(DealerApplication $application, ?string $note, User $actor): void
    {
        DB::transaction(function () use ($application, $note, $actor): void {
            $locked = DealerApplication::query()->lockForUpdate()->findOrFail($application->id);

            if (! $locked->isOpen()) {
                throw DealerApplicationException::alreadyDecided();
            }

            $locked->update(['status' => 'rejected', 'decision_note' => $note === null || trim($note) === '' ? null : trim($note), 'decided_by_user_id' => $actor->id, 'decided_at' => now()]);
        });

        $application->refresh();
        $this->audit->record('dealers', 'application_rejected', 'Dealer application rejected', ['application' => $application->public_id], $application, $actor);
        $this->notify($application, 'rejected');
    }

    /**
     * W-05: asks the applicant for what is missing. The question goes to them by e-mail; the application stays open and can
     * be asked again, approved or rejected.
     *
     * @throws DealerApplicationException
     */
    public function requestInformation(DealerApplication $application, string $question, User $actor): void
    {
        DB::transaction(function () use ($application, $question): void {
            $locked = DealerApplication::query()->lockForUpdate()->findOrFail($application->id);

            if (! $locked->isOpen()) {
                throw DealerApplicationException::alreadyDecided();
            }

            $locked->update(['status' => DealerApplication::INFO_REQUESTED, 'info_request_note' => trim($question), 'info_requested_at' => now()]);
        });

        $application->refresh();
        $this->audit->record('dealers', 'application_information_requested', 'Dealer application information requested', ['application' => $application->public_id], $application, $actor);
        // Every question is its own message, so the second one is not swallowed as a repeat of the first.
        $this->notify($application, DealerApplication::INFO_REQUESTED, $application->info_request_note, (string) $application->info_requested_at?->getTimestamp());
    }

    /**
     * The office's own remarks on an application. No message ever carries them (W-01) and the audit log keeps only their
     * length, because they may name people.
     */
    public function keepInternalNote(DealerApplication $application, ?string $note, User $actor): void
    {
        $note = mb_substr(trim((string) $note), 0, self::INTERNAL_NOTE_LENGTH);
        $application->update(['internal_note' => $note === '' ? null : $note]);

        if ($application->wasChanged('internal_note')) {
            $this->audit->record('dealers', 'application_note_saved', 'Dealer application internal note saved', ['application' => $application->public_id, 'length' => mb_strlen($note)], $application, $actor);
        }
    }

    private function notify(DealerApplication $application, string $status, ?string $note = null, string $attempt = '1', ?string $dealerCode = null): void
    {
        // The decision is already kept; a mail server that is down must not undo it.
        try {
            Mail::to($application->email)->send(MessageKey::tag(new DealerApplicationMail($application->locale, $status, $application->contact_name, $note ?? $application->decision_note, $dealerCode), MessageKey::of('dealer_application', 'application', $application->public_id, $attempt === '1' ? $status : $status.'-'.$attempt, 'mail')));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
