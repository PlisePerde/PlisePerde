<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Contracts\AdminLinks;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Mail\StaffAlertMail;
use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\DealerApplication;
use App\Models\Order;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\AfterResponse;
use App\Services\Messaging\MessageKey;
use App\Settings\AutomationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The team's notices about new work (BLD-53, BLD-54, CK-028): a new order, a return request, a contact message, a dealer application and a bank transfer waiting for approval go to the people who may work
 * with those screens; a visit goes only to the members of the installation team it is assigned to. A notice that cannot
 * be made never disturbs the work it is about.
 */
final readonly class TeamEventAlerts
{
    public function __construct(private StaffAlerts $alerts, private AutomationSettings $settings) {}

    public function orderPlaced(Order $order): void
    {
        $this->safely(function () use ($order): void {
            $notice = $this->notice('new_order', ['number' => $order->order_number], app(AdminLinks::class)->orders());
            $this->alerts->toHolders('ViewAny:Order', $notice);
            $this->mailCopy($this->settings->staff_mail_new_order_enabled, 'ViewAny:Order', $notice, 'new_order', $order->order_number);
        });
    }

    /**
     * A bank transfer or cash-on-delivery order waits for staff from its first minute (T3A-010): the transfer has to be matched, the
     * delivery order approved. A card order still unpaid is just an open checkout and tells nobody.
     */
    public function orderAwaitingStaff(Order $order): void
    {
        $this->safely(function () use ($order): void {
            $this->alerts->toHolders('ViewAny:Order', $this->notice('new_order_waiting', ['number' => $order->order_number], app(AdminLinks::class)->orders(), StaffNoticeLevel::Warning));
        });
    }

    public function returnRequested(string $orderNumber, string $returnPublicId): void
    {
        $this->safely(function () use ($orderNumber, $returnPublicId): void {
            $notice = $this->notice('new_return', ['number' => $orderNumber], app(AdminLinks::class)->returnRequest($returnPublicId));
            $this->alerts->toHolders('ViewAny:ReturnRequest', $notice);
            $this->mailCopy($this->settings->staff_mail_new_return_enabled, 'ViewAny:ReturnRequest', $notice, 'new_return', $returnPublicId);
        });
    }

    public function contactReceived(ContactMessage $message): void
    {
        $this->safely(function () use ($message): void {
            $notice = $this->notice($message->kind === ContactMessage::CALLBACK ? 'new_callback' : 'new_contact_message', [], app(AdminLinks::class)->contactMessage($message->public_id));
            $this->alerts->toHolders('ViewAny:ContactMessage', $notice);
            $this->mailCopy($this->settings->staff_mail_new_contact_enabled, 'ViewAny:ContactMessage', $notice, 'new_contact', $message->public_id);
        });
    }

    public function dealerApplicationReceived(DealerApplication $application): void
    {
        $this->safely(function () use ($application): void {
            $notice = $this->notice('new_dealer_application', [], app(AdminLinks::class)->dealerApplications());
            $this->alerts->toHolders('ViewAny:DealerApplication', $notice);
            $this->mailCopy($this->settings->staff_mail_new_dealer_application_enabled, 'ViewAny:DealerApplication', $notice, 'new_dealer_application', (string) $application->getKey());
        });
    }

    /**
     * A customer declared a bank transfer as paid (with or without a receipt): the payment waits for an operator.
     */
    public function bankTransferDeclared(Order $order): void
    {
        $this->safely(function () use ($order): void {
            $notice = $this->notice('pending_transfer', ['number' => $order->order_number], app(AdminLinks::class)->bankTransfers());
            $this->alerts->toHolders('ViewAny:BankTransferPayment', $notice);
            $this->mailCopy($this->settings->staff_mail_pending_transfer_enabled, 'ViewAny:BankTransferPayment', $notice, 'pending_transfer', $order->public_id);
        });
    }

    /**
     * A customer asked for a visit or a showroom appointment: the people who work with appointments hear of the new request (S-VC-5).
     */
    public function appointmentRequested(Appointment $appointment): void
    {
        $this->safely(function () use ($appointment): void {
            $notice = $this->notice('new_appointment_request', [], app(AdminLinks::class)->appointment($appointment->public_id));
            $this->alerts->toHolders('ViewAny:Appointment', $notice);
        });
    }

    /**
     * A customer opened a service request: the people who work with service requests hear of it (S-VC-5).
     */
    public function serviceRequested(string $serviceRequestPublicId): void
    {
        $this->safely(function () use ($serviceRequestPublicId): void {
            $notice = $this->notice('new_service_request', [], app(AdminLinks::class)->serviceRequest($serviceRequestPublicId));
            $this->alerts->toHolders('ViewAny:ServiceRequest', $notice);
        });
    }

    public function appointmentAssigned(Appointment $appointment): void
    {
        if ($appointment->installation_team_id === null) {
            return;
        }

        $this->safely(function () use ($appointment): void {
            $members = User::query()->whereIn('id', DB::table('installation_team_members')->where('installation_team_id', $appointment->installation_team_id)->select('user_id'))->get();
            $when = $appointment->scheduled_start_at === null ? '—' : app(ShopClock::class)->panelDateTime($appointment->scheduled_start_at);
            $notice = $this->notice('appointment', ['when' => $when], app(AdminLinks::class)->appointment($appointment->public_id), StaffNoticeLevel::Warning);

            foreach ($members as $member) {
                $this->alerts->toUser($member, $notice);
            }
        });
    }

    /**
     * The e-mail copy of a notice, when its setting is on: one sentence and the panel link, never customer data. The message key keeps a repeated event from mailing a person twice.
     */
    private function mailCopy(bool $enabled, string $permission, StaffNotice $notice, string $event, string $reference): void
    {
        if (! $enabled || $notice->actionUrl === null) {
            return;
        }

        // The visitor who caused the notice is answered first; the team's mail follows the response (ADR-0835).
        AfterResponse::run(function () use ($permission, $notice, $event, $reference): void {
            foreach ($this->alerts->recipientsOf($permission) as $user) {
                $this->safely(function () use ($user, $notice, $event, $reference): void {
                    $mailable = new StaffAlertMail($notice->title, (string) $notice->actionUrl, (string) $notice->actionLabel);
                    Mail::to($user->email)->send(MessageKey::tag($mailable, MessageKey::of($event, 'staff_alert', $reference.'-'.$user->id, '1', 'mail')));
                });
            }
        });
    }

    /**
     * @param  array<string, string>  $values
     */
    private function notice(string $key, array $values, string $url, StaffNoticeLevel $level = StaffNoticeLevel::Info): StaffNotice
    {
        $locale = config()->string('app.locale');

        return new StaffNotice((string) __('staff_alerts.'.$key, $values, $locale), $level, actionLabel: (string) __('staff_alerts.open', [], $locale), actionUrl: $url);
    }

    private function safely(\Closure $send): void
    {
        try {
            $send();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
