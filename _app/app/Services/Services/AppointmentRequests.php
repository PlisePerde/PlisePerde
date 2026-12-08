<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\AppointmentStatus;
use App\Exceptions\Services\AppointmentException;
use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Models\District;
use App\Models\Province;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Notifications\TeamEventAlerts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Takes a customer's appointment request: the kind must be on, a visit to the customer's address must be inside the service area
 * (checked on reference-data ids), and the preferred day respects the lead time (HZM-20, HZM-27, HZM-28). The exact time is the
 * admin's to confirm; the request only records a day and a part of the day.
 */
final readonly class AppointmentRequests
{
    public function __construct(private ServiceArea $area, private AppointmentSettings $settings, private AppointmentLifecycle $lifecycle, private ShopClock $clock, private ShopHours $hours, private AppointmentInterests $interests, private TeamEventAlerts $teamAlerts) {}

    /**
     * @param  array{kind: string, contact_name: string, contact_phone: string, contact_email: string|null, province_id: int|null, district_id: int|null, address_line: string|null, preferred_date: string|null, preferred_slot: string|null, party_size: int|null, note: string|null, locale: string, user_id: int|null, order_id?: int|null, interests?: list<int>}  $data
     * @param  'customer'|'admin'  $actor  who takes the request down; a staff member enters one the customer made by phone or in the shop
     *
     * @throws AppointmentException
     */
    public function submit(array $data, string $actor = 'customer', ?int $actorId = null): Appointment
    {
        $kind = $data['kind'];

        if (! in_array($kind, config()->array('appointments.kinds'), true) || ! $this->settings->kindEnabled($kind)) {
            throw AppointmentException::kindUnavailable($kind);
        }

        $needsArea = in_array($kind, config()->array('appointments.area_kinds'), true);

        if ($needsArea && ! $this->area->covers($data['province_id'], $data['district_id'])) {
            throw AppointmentException::outsideServiceArea();
        }

        if ($data['preferred_date'] !== null) {
            // Staff may write down a date further ahead than the website offers.
            $this->assertPreference($data['preferred_date'], $data['preferred_slot'], $actor === 'customer');
        }

        $appointment = DB::transaction(function () use ($data, $kind, $actor, $actorId): Appointment {
            $province = $data['province_id'] === null ? null : Province::query()->find($data['province_id']);
            $district = $data['district_id'] === null ? null : District::query()->find($data['district_id']);
            $appointment = new Appointment([
                'kind' => $kind, 'user_id' => $data['user_id'], 'order_id' => $data['order_id'] ?? null,
                'contact_name' => $data['contact_name'], 'contact_phone' => $data['contact_phone'], 'contact_email' => $data['contact_email'],
                'province_id' => $province?->id, 'district_id' => $district?->id,
                'address_snapshot' => $data['address_line'] === null ? null : ['province' => $province?->name, 'district' => $district?->name, 'address_line' => $data['address_line']],
                'preferred_date' => $data['preferred_date'], 'preferred_slot' => $data['preferred_slot'], 'party_size' => $data['party_size'],
                'note' => $data['note'], 'locale' => $data['locale'],
                'interests' => $this->interests->known($data['interests'] ?? []),
            ]);
            $appointment->forceFill(['status' => AppointmentStatus::Requested->value, 'version' => 1]);
            $appointment->save();
            $this->lifecycle->record($appointment, null, AppointmentStatus::Requested->value, $actor, $actor === 'customer' ? $data['user_id'] : $actorId, null);

            return $appointment;
        });

        if ($actor === 'customer') {
            $this->teamAlerts->appointmentRequested($appointment);
        }

        app(MemberNews::class)->appointment($appointment, AppointmentStatus::Requested->value, AppointmentStatus::Requested->value.'-'.$appointment->version);

        if ($appointment->contact_email !== null) {
            try {
                Mail::to($appointment->contact_email)->send(MessageKey::tag(new AppointmentMail($appointment, AppointmentStatus::Requested->value), MessageKey::of('appointment', 'appointment', $appointment->public_id, AppointmentStatus::Requested->value.'-'.$appointment->version, 'mail')));
            } catch (Throwable $exception) {
                // The request is saved; a mail failure must not show the customer an error page and invite a second request.
                report($exception);
            }
        }

        return $appointment;
    }

    /**
     * The preferred day respects the lead time and is a working day on which the chosen day part has open hours (HZM-16,
     * HZM-34): a closed day or a holiday is never asked for.
     *
     * @throws AppointmentException
     */
    public function assertPreference(string $date, ?string $slot, bool $withinHorizon = true): void
    {
        $timezone = $this->clock->now()->getTimezone();
        $day = CarbonImmutable::parse($date, $timezone)->startOfDay();

        if ($this->clock->now()->startOfDay()->addDays($this->settings->leadDays())->greaterThan($day)) {
            throw AppointmentException::dateTooSoon();
        }

        if ($withinHorizon && $day->greaterThan($this->clock->now()->startOfDay()->addDays($this->settings->leadDays() + $this->settings->horizonDays()))) {
            throw AppointmentException::dateTooFar();
        }

        $parts = $this->hours->dayPartsOn($day);

        if ($parts === [] || ($slot !== null && ! in_array($slot, $parts, true))) {
            throw AppointmentException::shopClosed();
        }
    }
}
