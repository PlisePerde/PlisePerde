<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Enums\OrderStatus;
use App\Enums\OtpResult;
use App\Exceptions\Services\AppointmentException;
use App\Models\Appointment;
use App\Models\Order;
use App\Services\Identity\OtpService;
use App\Services\Identity\PhoneNormalizer;
use App\Services\Messaging\OtpDelivery;
use App\Services\Orders\OrderStatusTransitionService;
use App\Services\Outbox\Outbox;
use App\Services\Shipping\OrderDeliveryCompletion;
use App\Settings\GeneralSettings;
use App\Settings\ServiceSettings;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * The end of an on-site visit (HZM-40..HZM-43): start, dispute or complete. What completing asks depends on the kind
 * (CompletionRules): the minimum number of photos, every mandatory checklist item done or ruled out with a reason, a written
 * result and the customer's confirmation (a code sent to their phone, or their name on the screen). A confirmed visit writes one
 * confirmation row, closes the visit and delivers the order in one transaction; asking again returns the same confirmation. A
 * survey needs no confirmation and delivers nothing.
 */
final readonly class InstallationCompletion
{
    private const string INSTALLATION_KIND = 'installation';

    public function __construct(
        private AppointmentLifecycle $lifecycle,
        private AppointmentPhotos $photos,
        private InstallationChecklist $checklist,
        private ChecklistAnswers $answers,
        private ServiceSettings $settings,
        private OtpService $otp,
        private OtpDelivery $delivery,
        private OrderStatusTransitionService $orders,
        private AppointmentDisputeAlert $alert,
        private SignatureImage $signatures,
        private OrderDeliveryCompletion $completion,
        private Outbox $outbox,
        private PhoneNormalizer $phones,
        private GeneralSettings $general,
    ) {}

    public function start(Appointment $appointment, int $userId): Appointment
    {
        // A team starts a visit on its planned shop day or later, never before it (TD-217).
        if ($appointment->scheduled_start_at !== null && $appointment->scheduled_start_at->copy()->setTimezone($this->general->timezone)->startOfDay()->greaterThan(now($this->general->timezone)->startOfDay())) {
            throw AppointmentException::tooEarlyToStart();
        }

        return $this->lifecycle->transition($appointment, 'in_progress', 'team', $userId);
    }

    /**
     * The customer does not accept the work: the visit is marked disputed with the team's note (HZM-41).
     */
    public function dispute(Appointment $appointment, int $userId, string $note): Appointment
    {
        if ($appointment->status !== AppointmentStatus::InProgress->value) {
            throw AppointmentException::notInProgress();
        }

        $disputed = $this->lifecycle->transition($appointment, 'disputed', 'team', $userId, $note);
        $this->alert->raise($disputed);

        return $disputed;
    }

    /**
     * Sends the confirmation code to the phone on the appointment (HZM-40).
     */
    public function sendCode(Appointment $appointment, string $locale): void
    {
        $this->assertTextable($appointment);

        $this->delivery->send('delivery_confirmation', 'sms', $appointment->contact_phone, $locale, $appointment->user_id);
    }

    /**
     * @param  list<int>  $checkedItemIds
     * @param  string  $method  `sms_code` (the code is `$proof`) or `on_screen_signature` (the signer's name is `$proof`, the drawn signature is `$signature`)
     * @param  array<int, string>  $notApplicable  item id => why it does not apply
     * @return int|null the confirmation id; null for a kind that asks for no customer confirmation
     *
     * @throws AppointmentException
     */
    public function complete(Appointment $appointment, int $userId, array $checkedItemIds, string $method, string $proof, string $locale, ?string $signature = null, array $notApplicable = [], ?string $note = null): ?int
    {
        $rules = CompletionRules::of($appointment);
        $existing = DB::table('delivery_confirmations')->where('appointment_id', $appointment->id)->value('id');

        if ($existing !== null) {
            return (int) $existing;
        }

        if (! $rules->customerConfirmation && Appointment::query()->whereKey($appointment->id)->where('status', AppointmentStatus::Completed->value)->exists()) {
            return null;
        }

        if ($appointment->status !== AppointmentStatus::InProgress->value) {
            throw AppointmentException::notInProgress();
        }

        $minimum = max(1, $this->settings->installation_min_photos);

        foreach ($rules->photoPhases as $phase) {
            if ($this->photos->count($appointment, $phase) < $minimum) {
                throw AppointmentException::photosMissing();
            }
        }

        $snapshot = $this->answers->snapshot($this->checklist->for($appointment, $locale), $checkedItemIds, $notApplicable);
        $note = $note === null || trim($note) === '' ? null : mb_substr(trim($note), 0, config()->integer('appointments.max_note_length'));

        if ($rules->resultNote && $note === null) {
            throw AppointmentException::resultNoteRequired();
        }

        if (! $rules->customerConfirmation) {
            $this->closeWithReport($appointment, $userId, ['note' => $note, 'checklist' => $snapshot]);

            return null;
        }

        // Checked before the code is spent: a code burnt on a delivery that cannot be confirmed yet would force the customer to ask for a new one.
        $orderStatus = $appointment->order_id === null ? null : Order::query()->whereKey($appointment->order_id)->value('status');

        if ($orderStatus !== null && ! in_array($orderStatus instanceof OrderStatus ? $orderStatus : OrderStatus::tryFrom((string) $orderStatus), [OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered], true)) {
            throw AppointmentException::orderNotReady();
        }

        $proof = trim($proof);

        if ($method === 'sms_code') {
            $this->assertTextable($appointment);
        }

        if (! match ($method) {
            'sms_code' => $proof !== '' && $this->otp->verify('delivery_confirmation', 'sms', $appointment->contact_phone, $proof) === OtpResult::Verified,
            'on_screen_signature' => mb_strlen($proof) >= 2 && $signature !== null,
            default => false,
        }) {
            throw AppointmentException::confirmationInvalid();
        }

        $signatureBytes = $method === 'on_screen_signature' && $signature !== null ? $this->signatures->fromDataUrl($signature) : null;

        try {
            $id = $this->confirm($appointment, $userId, $method, $proof, $snapshot, $note === null ? null : ['note' => $note], $signatureBytes);
        } catch (UniqueConstraintViolationException) {
            // A second request for the same visit won the race; there is still one confirmation (HZM-43).
            return (int) DB::table('delivery_confirmations')->where('appointment_id', $appointment->id)->value('id');
        }

        return $id;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function closeWithReport(Appointment $appointment, int $userId, array $report): void
    {
        DB::transaction(function () use ($appointment, $userId, $report): void {
            $this->writeReport($appointment, $report);
            $this->lifecycle->transition($appointment, AppointmentStatus::Completed->value, 'team', $userId);
        });
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function writeReport(Appointment $appointment, array $report): void
    {
        // The screen reads this document later, so it carries its format version (DBC-38).
        DB::table('appointments')->where('id', $appointment->id)->update(['completion_report' => json_encode(['v' => 1] + $report, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * @param  list<array<string, mixed>>  $snapshot
     * @param  array<string, mixed>|null  $report
     */
    private function confirm(Appointment $appointment, int $userId, string $method, string $proof, array $snapshot, ?array $report, ?string $signatureBytes): int
    {
        $stored = null;

        try {
            return $this->confirmInTransaction($appointment, $userId, $method, $proof, $snapshot, $report, $signatureBytes, $stored);
        } catch (Throwable $exception) {
            // The rows rolled back; the signature file written on the way must not stay behind as a personal file nobody refers to.
            if ($stored !== null) {
                Storage::disk('local')->delete($stored);
            }

            throw $exception;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $snapshot
     * @param  array<string, mixed>|null  $report
     */
    private function confirmInTransaction(Appointment $appointment, int $userId, string $method, string $proof, array $snapshot, ?array $report, ?string $signatureBytes, ?string &$stored): int
    {
        return DB::transaction(function () use ($appointment, $userId, $method, $proof, $snapshot, $report, $signatureBytes, &$stored): int {
            $order = $appointment->order_id === null ? null : Order::query()->lockForUpdate()->find($appointment->order_id);

            if ($order !== null && ! in_array($order->status, [OrderStatus::Packed, OrderStatus::Shipped, OrderStatus::Delivered], true)) {
                throw AppointmentException::orderNotReady();
            }

            $id = DB::table('delivery_confirmations')->insertGetId([
                'order_id' => $order?->id, 'appointment_id' => $appointment->id, 'confirmed_by_user_id' => $userId, 'method' => $method,
                'signer_name' => $method === 'on_screen_signature' ? mb_substr($proof, 0, 200) : null, 'signature_path' => $stored = ($signatureBytes === null ? null : $this->storeSignature($appointment, $signatureBytes)), 'checklist_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'confirmed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            if ($report !== null) {
                $this->writeReport($appointment, $report);
            }

            $this->lifecycle->transition($appointment, AppointmentStatus::Completed->value, 'team', $userId);

            if ($order !== null) {
                if ($order->status === OrderStatus::Packed) {
                    $order = $this->orders->transition($order, OrderStatus::Shipped, 'handed_to_installation_team', 'system', $userId);
                }

                // Parcels still on their way keep the order shipped until they arrive too (KRG-30).
                $this->completion->attempt($order, 'installation_confirmed', 'system', $userId);
            }

            // The receipt is a side effect: written to the outbox with the delivery, rendered and mailed afterwards (HZM-42, SPR-08).
            $this->outbox->publish(DeliveryReceiptHandler::TOPIC, 'appointment:'.$appointment->public_id, ['v' => 1, 'appointment_public_id' => $appointment->public_id]);

            // A finished installation (not a repair or a survey) also gets its own "complete" notice with the satisfaction link (CK-028).
            if ($appointment->kind === self::INSTALLATION_KIND) {
                $this->outbox->publish(InstallationCompletedHandler::TOPIC, 'appointment:'.$appointment->public_id, ['v' => 1, 'appointment_public_id' => $appointment->public_id]);
            }

            return $id;
        });
    }

    /**
     * A text message cannot reach a landline: the visit is then confirmed on screen (MUS-38).
     */
    private function assertTextable(Appointment $appointment): void
    {
        if (! $this->phones->canReceiveSms($appointment->contact_phone)) {
            throw AppointmentException::smsNotPossible();
        }
    }

    /**
     * The signature goes to the private disk under a random name inside the visit's own folder (never a public file).
     */
    private function storeSignature(Appointment $appointment, string $bytes): string
    {
        $path = 'appointments/'.$appointment->public_id.'/signature-'.Str::uuid().'.png';
        Storage::disk('local')->put($path, $bytes);

        return $path;
    }
}
