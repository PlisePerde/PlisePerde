<?php

declare(strict_types=1);

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\PrivacyRequests\PrivacyRequestResource;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\PrivacyRequest;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The rest of the customer page's lists: saved addresses, visits, messages sent and data-protection requests
 * (docs/06-panels/blueprints/admin-customer.md, V-02). Each list is bounded; the section around it checks the permission.
 */
final class CustomerProfileRows
{
    private const int LIMIT = 100;

    /**
     * @return list<array{label: string, text: string}>
     */
    public static function addresses(Customer $customer): array
    {
        return array_values(DB::table('customer_addresses as a')->leftJoin('districts as d', 'd.id', '=', 'a.district_id')->leftJoin('provinces as p', 'p.id', '=', 'a.province_id')
            ->where('a.user_id', $customer->id)->orderBy('a.id')->limit(self::LIMIT)
            ->get(['a.label', 'a.first_name', 'a.last_name', 'a.company_name', 'a.neighbourhood_name', 'a.address_line1', 'a.address_line2', 'a.postal_code', 'd.name as district', 'p.name as province', 'a.region_text', 'a.city_text', 'a.country_code', 'a.directions', 'a.phone'])
            ->map(static fn (object $row): array => [
                'label' => (string) ($row->label ?? '—'),
                'text' => implode(', ', array_filter([trim($row->first_name.' '.$row->last_name), $row->company_name, $row->neighbourhood_name, $row->address_line1, $row->address_line2, $row->postal_code, $row->district ?? $row->city_text, $row->province ?? $row->region_text, $row->country_code, $row->directions, $row->phone], static fn (mixed $part): bool => is_string($part) && $part !== '')),
            ])->all());
    }

    /**
     * @return list<array{date: string, kind: string, status: string, url: string|null}>
     */
    public static function appointments(Customer $customer): array
    {
        return array_values(Appointment::query()->where('user_id', $customer->id)->orderByDesc('id')->limit(self::LIMIT)->get()
            ->map(static fn (Appointment $visit): array => [
                'date' => $visit->scheduled_start_at !== null ? app(ShopClock::class)->panelDateTime($visit->scheduled_start_at) : ($visit->preferred_date === null ? '—' : CarbonImmutable::parse((string) $visit->preferred_date)->format(config()->string('regional.date_format'))),
                'kind' => (string) __('mail.appointment.kind.'.$visit->kind),
                'status' => (string) __('admin.appointments.statuses.'.$visit->status),
                'url' => AppointmentResource::canView($visit) ? AppointmentResource::getUrl('view', ['record' => $visit]) : null,
            ])->all());
    }

    /**
     * @return list<array{date: string, template: string, channel: string, status: string}> no recipient is read
     */
    public static function messages(Customer $customer): array
    {
        return array_values(DB::table('message_logs')->where('user_id', $customer->id)->orderByDesc('id')->limit(self::LIMIT)->get(['template_key', 'channel', 'status', 'queued_at', 'sent_at'])
            ->map(static function (object $row): array {
                $template = 'mail_templates.'.$row->template_key;
                $status = 'order_ops.appointment.message_statuses.'.$row->status;

                return [
                    'date' => app(ShopClock::class)->panelDateTime(($row->sent_at ?? $row->queued_at).' UTC'),
                    'template' => trans()->has($template) ? (string) __($template) : (string) $row->template_key,
                    'channel' => (string) $row->channel,
                    'status' => trans()->has($status) ? (string) __($status) : (string) $row->status,
                ];
            })->all());
    }

    /**
     * @return list<array{date: string, kind: string, status: string, url: string|null}>
     */
    public static function privacyRequests(Customer $customer): array
    {
        return array_values(PrivacyRequest::query()->where('user_id', $customer->id)->orderByDesc('id')->limit(self::LIMIT)->get()
            ->map(static fn (PrivacyRequest $request): array => [
                'date' => $request->getAttribute('created_at') === null ? '—' : app(ShopClock::class)->panelDateTime($request->getAttribute('created_at')),
                'kind' => (string) __('privacy_admin.kinds.'.$request->getAttribute('kind')),
                'status' => (string) __('privacy_admin.statuses.'.$request->getAttribute('status')),
                'url' => PrivacyRequestResource::canView($request) ? PrivacyRequestResource::getUrl('view', ['record' => $request]) : null,
            ])->all());
    }
}
