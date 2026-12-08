<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Enums\AppointmentKind;
use App\Exceptions\Services\AppointmentException;
use App\Livewire\Concerns\ChecksHumanToken;
use App\Livewire\Concerns\ChoosesPhoneCountry;
use App\Livewire\Concerns\GuardsAgainstBots;
use App\Livewire\Concerns\SearchesAddressPlaces;
use App\Models\Appointment;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use App\Rules\SafeUpload;
use App\Services\Content\MeasuringGuide;
use App\Services\Customers\MemberContact;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\ConsentPreferences;
use App\Services\Messaging\WhatsAppChatLink;
use App\Services\Security\RateLimits;
use App\Services\Security\RetryAfter;
use App\Services\Security\UploadImageTypes;
use App\Services\Services\AppointmentInterests;
use App\Services\Services\AppointmentPhotos;
use App\Services\Services\AppointmentRequests;
use App\Services\Services\AppointmentSettings;
use App\Services\Services\ServiceArea;
use App\Services\Services\ShopHours;
use App\Settings\ContactSettings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The appointment request form (measurement, survey, showroom visit): no account needed (HZM-27), a hidden field catches bots, the
 * shared `forms` limiter slows floods (HZM-29). An address outside the service area cannot be sent; the page says why and offers the
 * measuring guide and WhatsApp instead (HZM-28). The customer states a day and a part of the day; the exact time is confirmed later.
 */
final class AppointmentForm extends Component
{
    use ChecksHumanToken;
    use ChoosesPhoneCountry;
    use SearchesAddressPlaces;
    use WithFileUploads;

    private const string TEMPORARY_FOLDER = 'appointments/tmp';

    use GuardsAgainstBots;

    public string $kind = AppointmentKind::Measurement->value;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $provinceId = '';

    public string $districtId = '';

    public string $addressLine = '';

    public string $preferredDate = '';

    public string $preferredSlot = '';

    public string $partySize = '';

    public string $note = '';

    /** @var list<string> chosen category ids */
    public array $interests = [];

    /** @var list<mixed> */
    public array $photos = [];

    /** Commercial messages are a separate, unchecked choice; the visit's own messages never depend on it (HZM-31). */
    public bool $marketingConsent = false;

    public bool $sent = false;

    public ?string $failure = null;

    public function mount(string $kind = ''): void
    {
        $this->kind = in_array($kind, config()->array('appointments.public_kinds'), true) ? $kind : AppointmentKind::Measurement->value;
        $this->preferredSlot = (string) array_key_first(config()->array('appointments.slot_start_hour'));
        $this->prefillMemberContact();
    }

    /**
     * A signed-in customer does not type again the name, e-mail and phone the account holds.
     */
    private function prefillMemberContact(): void
    {
        $member = Auth::user();

        if (! $member instanceof User) {
            return;
        }

        $contact = app(MemberContact::class)->of($member);
        $this->name = trim($contact['first_name'].' '.$contact['last_name']);
        $this->email = $contact['email'];
        $this->phone = $contact['phone'];

        // The default delivery address is where the visit usually happens, so the area and the street come filled in too (T3A-020).
        $address = CustomerAddress::defaultShippingOf($member->id);

        if ($address instanceof CustomerAddress && $address->province_id !== null && $address->district_id !== null) {
            $this->provinceId = (string) $address->province_id;
            $this->districtId = (string) $address->district_id;
            $this->addressLine = trim($address->address_line1.' '.$address->address_line2);
        }
    }

    public function updatedProvinceId(): void
    {
        $this->districtId = '';
    }

    public function updatedPreferredDate(): void
    {
        $parts = $this->dayParts();

        if (! in_array($this->preferredSlot, $parts, true)) {
            $this->preferredSlot = $parts[0] ?? '';
        }
    }

    public function submit(): void
    {
        $this->failure = null;
        $this->validate(['kind' => ['required', Rule::in(config()->array('appointments.public_kinds'))]]);
        $needsArea = in_array($this->kind, config()->array('appointments.area_kinds'), true);

        $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email:rfc', 'max:254'],
            'provinceId' => [$needsArea ? 'required' : 'nullable', 'integer'],
            'districtId' => [$needsArea ? 'required' : 'nullable', 'integer'],
            'addressLine' => [$needsArea ? 'required' : 'nullable', 'string', 'max:300'],
            'preferredDate' => ['required', 'date'],
            'preferredSlot' => ['required', Rule::in($this->dayParts())],
            'partySize' => ['nullable', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:'.config()->integer('appointments.max_note_length')],
            'interests' => ['array'],
            'interests.*' => [Rule::in(array_map(strval(...), array_keys(app(AppointmentInterests::class)->options(app()->getLocale()))))],
            'photos' => ['array', 'max:'.($this->asksPhoto() ? config()->integer('appointments.max_request_photos') : 0)],
            'photos.*' => ['image', 'mimes:'.implode(',', app(UploadImageTypes::class)->extensions()), new SafeUpload],
            'marketingConsent' => ['boolean'],
        ]);

        $phone = $this->phoneE164($this->phone);

        if ($phone === null) {
            $this->addError('phone', (string) __('customer.profile.phone_invalid'));

            return;
        }

        if ($this->botTrapped()) {
            $this->sent = true;

            return;
        }

        if ($this->submittedTooFast() || $this->humanCheckFailed()) {
            return;
        }

        $limits = app(RateLimits::class)->values('forms');
        $key = 'appointment:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $limits['max'])) {
            $this->failure = RetryAfter::append((string) __('store.appointment.too_many'), $key);

            return;
        }

        RateLimiter::hit($key, $limits['decay_seconds']);

        try {
            $appointment = app(AppointmentRequests::class)->submit([
                'kind' => $this->kind, 'contact_name' => trim($this->name), 'contact_phone' => $phone, 'contact_email' => trim($this->email) === '' ? null : trim($this->email),
                'province_id' => $this->provinceId === '' ? null : (int) $this->provinceId, 'district_id' => $this->districtId === '' ? null : (int) $this->districtId,
                'address_line' => trim($this->addressLine) === '' ? null : trim($this->addressLine), 'preferred_date' => $this->preferredDate, 'preferred_slot' => $this->preferredSlot,
                'party_size' => $this->partySize === '' ? null : (int) $this->partySize, 'note' => trim($this->note) === '' ? null : trim($this->note),
                'locale' => app()->getLocale(), 'user_id' => Auth::id() === null ? null : (int) Auth::id(),
                'interests' => $this->asksInterests() ? array_map(intval(...), $this->interests) : [],
            ]);
        } catch (AppointmentException $exception) {
            $settings = app(AppointmentSettings::class);
            $lead = $settings->leadDays();
            $this->failure = trans_choice('store.appointment.errors.'.$exception->reason, $lead, ['lead' => $lead, 'days' => $lead + $settings->horizonDays()]);

            return;
        }

        $this->attachPhotos($appointment);
        $this->recordConsent($phone);

        $this->reset('name', 'phone', 'email', 'provinceId', 'districtId', 'addressLine', 'preferredDate', 'partySize', 'note', 'interests', 'photos', 'marketingConsent');
        $this->sent = true;
    }

    private function asksPhoto(): bool
    {
        return in_array($this->kind, config()->array('appointments.photo_kinds'), true);
    }

    private function asksInterests(): bool
    {
        return in_array($this->kind, config()->array('appointments.interest_kinds'), true);
    }

    private function attachPhotos(Appointment $appointment): void
    {
        $disk = Storage::disk('local');

        foreach ($this->photos as $photo) {
            if (! $photo instanceof UploadedFile) {
                continue;
            }

            $path = (string) $photo->store(self::TEMPORARY_FOLDER, 'local');

            try {
                app(AppointmentPhotos::class)->add($appointment, 'request', (string) $disk->get($path), null);
            } catch (AppointmentException $exception) {
                // The request is saved; a picture that cannot be re-encoded is dropped and reported.
                report($exception);
            } finally {
                $disk->delete($path);
            }
        }
    }

    private function recordConsent(string $phone): void
    {
        if (! $this->marketingConsent) {
            return;
        }

        $member = Auth::user();
        app(ConsentPreferences::class)->apply($member instanceof User ? $member : null, app()->getLocale(), trim($this->email), $phone, trim($this->email) === '' ? ['sms' => true] : ['email' => true, 'sms' => true], 'appointment_form', request()->ip());
    }

    /**
     * The day parts a visitor may prefer: the ones the schedule knows an hour for.
     *
     * @return list<string>
     */
    private function dayParts(): array
    {
        $date = $this->chosenDay();

        return $date instanceof CarbonImmutable
            ? app(ShopHours::class)->dayPartsOn($date)
            : array_map(strval(...), array_keys(config()->array('appointments.slot_start_hour')));
    }

    private function chosenDay(): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->preferredDate) !== 1) {
            return null;
        }

        return CarbonImmutable::parse($this->preferredDate, app(ShopClock::class)->now()->getTimezone())->startOfDay();
    }

    /**
     * The open days a visit may be asked for, so a closed day or a holiday cannot be picked (HZM-16, HZM-34).
     *
     * @return array<string, string> date => written in the reader's language
     */
    private function dayOptions(): array
    {
        $locale = app()->getLocale();
        $first = app(ShopClock::class)->now()->startOfDay()->addDays(app(AppointmentSettings::class)->leadDays());
        $options = [];

        foreach (app(ShopHours::class)->openDays($first, app(AppointmentSettings::class)->horizonDays()) as $day) {
            $options[$day->toDateString()] = $day->settings(['locale' => $locale])->isoFormat('dddd, LL');
        }

        return $options;
    }

    protected function placeBoxes(): array
    {
        return ['deliveryPlace' => ['provinceId', 'districtId']];
    }

    public function render(): View
    {
        $area = app(ServiceArea::class);
        $needsArea = in_array($this->kind, config()->array('appointments.area_kinds'), true);
        $districts = $this->provinceId === '' ? collect() : District::activeOf((int) $this->provinceId);
        $outside = $needsArea && $this->provinceId !== '' && $this->districtId !== '' && ! $area->covers((int) $this->provinceId, (int) $this->districtId);

        return view('livewire.store.appointment-form', [
            'provinces' => Province::activeByName(),
            'districts' => $districts,
            'needsArea' => $needsArea,
            'whatsappUrl' => $this->whatsappUrl(),
            'dayParts' => $this->dayParts(),
            'asksPartySize' => in_array($this->kind, config()->array('appointments.party_size_kinds'), true),
            'outside' => $outside,
            'areaNames' => collect($area->provinces())->pluck('name')->implode(', '),
            'dayOptions' => $this->dayOptions(),
            'interestOptions' => $this->asksInterests() ? app(AppointmentInterests::class)->options(app()->getLocale()) : [],
            'asksPhoto' => $this->asksPhoto(),
            'maxPhotos' => config()->integer('appointments.max_request_photos'),
            'accept' => implode(',', app(UploadImageTypes::class)->mimes()),
            'guideUrl' => $outside ? app(MeasuringGuide::class)->url(app()->getLocale()) : null,
        ]);
    }

    private function whatsappUrl(): ?string
    {
        $chat = app(WhatsAppChatLink::class);
        $number = app(ContactSettings::class)->whatsapp_e164;

        return $chat->canOpen($number) ? $chat->to($number) : null;
    }
}
