<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Exceptions\Service\ServiceRequestException;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\CustomerPanelPaths;
use App\ValueObjects\Money;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Work outside the warranty is offered with its price and done only after a recorded yes (IAD-74): the customer answers on their
 * account or order page; staff may record a phone answer with a note. The offer and the answer are shown to both sides and audited.
 */
final readonly class ServicePaidWork
{
    public const string APPROVED = 'approved';

    public const string DECLINED = 'declined';

    private const string OUT_OF_WARRANTY = 'out_of_warranty';

    public function __construct(private BaseCurrency $currencies, private MoneyFormatter $formatter, private ServiceRequestWorkflow $workflow, private AuditLogger $audit, private CustomerPanelPaths $paths) {}

    public function mayOffer(ServiceRequest $request): bool
    {
        return $request->warranty_result === self::OUT_OF_WARRANTY && ! in_array($request->status, ['closed', 'declined', 'resolved', 'remote_resolved'], true)
            && DB::table('service_requests')->where('id', $request->id)->value('paid_work_decision') !== self::APPROVED;
    }

    public function offer(ServiceRequest $request, int $amountMinor, string $description, User $actor): void
    {
        if (! $this->mayOffer($request) || $amountMinor < 1 || trim($description) === '') {
            throw ServiceRequestException::notAllowed($request->status, 'paid_work');
        }

        DB::table('service_requests')->where('id', $request->id)->update([
            'paid_work_amount_minor' => $amountMinor, 'paid_work_currency' => $this->currencies->code(), 'paid_work_description' => trim($description),
            'paid_work_offered_at' => now(), 'paid_work_decision' => null, 'paid_work_decided_at' => null, 'paid_work_decided_by' => null, 'paid_work_decision_note' => null, 'updated_at' => now(),
        ]);
        $this->workflow->addMessage($request->public_id, $this->offerText($request->public_id, $this->readerLanguage($request->user_id)), $actor->id, false);
        $this->audit->record('service_request', 'paid_work_offered', 'Paid work offered', ['request' => $request->public_id, 'amount_minor' => $amountMinor], $request, $actor);
    }

    /**
     * The offer is stored in the request's thread once, so it is written in the language its member chose (ADR-0754); a request
     * without a member reads the shop's main language.
     */
    private function readerLanguage(?int $userId): string
    {
        $preferred = $userId === null ? null : User::query()->whereKey($userId)->value('preferred_locale');

        return $this->paths->memberLocale(is_string($preferred) ? $preferred : $this->paths->defaultLocale());
    }

    public function isOpen(stdClass $row): bool
    {
        return $row->paid_work_offered_at !== null && $row->paid_work_decision === null && $row->status !== 'closed';
    }

    /**
     * @param  'customer'|'staff'  $by
     */
    public function decide(string $publicId, bool $approved, string $by, ?int $actorId, ?string $note = null): void
    {
        if ($by === 'staff' && trim((string) $note) === '') {
            throw ServiceRequestException::noteRequired();
        }

        DB::transaction(function () use ($publicId, $approved, $by, $note): void {
            $row = DB::table('service_requests')->where('public_id', $publicId)->lockForUpdate()->firstOrFail();

            if (! $this->isOpen($row)) {
                throw ServiceRequestException::notAllowed((string) $row->status, 'paid_work_decision');
            }

            DB::table('service_requests')->where('id', $row->id)->update([
                'paid_work_decision' => $approved ? self::APPROVED : self::DECLINED, 'paid_work_decided_at' => now(), 'paid_work_decided_by' => $by,
                'paid_work_decision_note' => trim((string) $note) === '' ? null : trim((string) $note), 'updated_at' => now(),
            ]);
        });
        $this->audit->record('service_request', 'paid_work_decided', 'Paid work answered', ['request' => $publicId, 'approved' => $approved, 'by' => $by], null, $actorId === null ? null : User::query()->find($actorId));
    }

    /**
     * The offer in the reader's language: the amount in the shop currency, then the staff's description.
     */
    public function offerText(string $publicId, string $locale): string
    {
        $row = DB::table('service_requests')->where('public_id', $publicId)->firstOrFail(['paid_work_amount_minor', 'paid_work_currency', 'paid_work_description']);
        $amount = $this->formatter->format(Money::ofMinor((int) $row->paid_work_amount_minor, (string) $row->paid_work_currency, $this->currencies->exponentOf((string) $row->paid_work_currency)), $locale);

        return __('returns.paid_work.offer', ['amount' => $amount], $locale).' '.$row->paid_work_description;
    }
}
