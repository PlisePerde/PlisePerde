<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Localization\SizeFormatter;
use App\Services\Orders\LineOptions;
use App\Settings\DocumentSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The installation team's job sheet of one confirmed visit (DOK-25): who, where, how to get there and what to mount. It never
 * carries an amount, payment or invoice. An internal document in the business language, made fresh each time (DOK-12, DOK-31).
 */
final readonly class InstallationSheet
{
    private const array ADDRESS_KEYS = ['address_line', 'neighbourhood', 'district', 'province'];

    public function __construct(
        private DocumentSettings $documents,
        private DocumentIdentity $identity,
        private SizeFormatter $sizes,
        private LineOptions $options,
        private ShopClock $clock,
        private PdfFactory $pdf,
        private AuditLogger $audit,
    ) {}

    /**
     * Only a visit that is confirmed (or moved, or under way) has a job sheet; a showroom visit is no installation.
     */
    public function isAvailable(Appointment $appointment): bool
    {
        return in_array($appointment->status, [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value, AppointmentStatus::InProgress->value], true)
            && ! in_array($appointment->kind, ['showroom_visit', 'measurement'], true);
    }

    /**
     * The caller has checked that this member may see the visit's personal data.
     */
    public function download(Appointment $appointment, User $actor): string
    {
        $pdf = $this->pdf->render($this->html($appointment), pageNumberLocale: $this->documents->internal_locale);
        $this->audit->record('documents', 'downloaded', 'Installation sheet downloaded', ['document' => 'installation_sheet', 'appointment' => $appointment->public_id, 'personal_data' => true], $appointment, $actor);

        return $pdf;
    }

    public function html(Appointment $appointment): string
    {
        $locale = $this->documents->internal_locale;
        $address = (array) ($appointment->address_snapshot ?? []);
        $order = $appointment->order_id === null ? null : DB::table('orders')->where('id', $appointment->order_id)->first(['order_number']);

        return view('pdf.installation-sheet', [
            'locale' => $locale,
            'identity' => $this->identity->for($locale),
            'number' => $order?->order_number,
            'reference' => $appointment->public_id,
            'kind' => (string) __('mail.appointment.kind.'.$appointment->kind, [], $locale),
            'scheduled' => $appointment->scheduled_start_at === null ? null : $this->clock->longDateTime($appointment->scheduled_start_at, $locale)
                .($appointment->scheduled_end_at === null ? '' : ' – '.$this->clock->longDateTime($appointment->scheduled_end_at, $locale)),
            'name' => $appointment->contact_name,
            'phone' => $appointment->contact_phone,
            'address' => implode(', ', array_filter(array_map(static fn (string $key): string => (string) ($address[$key] ?? ''), self::ADDRESS_KEYS))),
            'directions' => (string) ($address['directions'] ?? $appointment->note ?? ''),
            'items' => $appointment->order_id === null ? [] : $this->items($appointment->order_id, $locale),
        ])->render();
    }

    /**
     * What there is to mount, without any amount: the same lines the sheet prints.
     *
     * @return list<array{line_no: int, name: string, options: list<string>, size: string|null, quantity: int}>
     */
    public function items(int $orderId, string $locale): array
    {
        return array_values(DB::table('order_items')->where('order_id', $orderId)->orderBy('line_no')->get()->map(fn (stdClass $item): array => [
            'line_no' => (int) $item->line_no,
            'name' => (string) $item->product_title_snapshot,
            'options' => $this->options->labels($item),
            'size' => $item->width_mm === null ? null : $this->sizes->millimetreSize((int) $item->width_mm, (int) $item->height_mm, $locale),
            'quantity' => (int) $item->quantity,
        ])->all());
    }
}
