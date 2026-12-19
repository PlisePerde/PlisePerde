<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\BackupType;
use App\Enums\ImportChargesPayer;
use App\Models\Country;
use App\Models\Currency;
use App\Services\Localization\Locales;
use App\Services\Operations\LiveMode;
use App\Services\Pricing\MountingChoices;
use App\Services\Pwa\PwaIcons;
use App\Services\Shipping\CarrierNames;
use App\Settings\SecuritySettings;
use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Image;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Replaces the plain text box of a code-valued setting (driver, mode, currency, language, time) with a picker, so staff never type a raw code.
 */
final readonly class SettingsChoiceFields
{
    private const string LIVE_MODES = 'modes';

    /** @var list<string> settings that hold a time of day (H:i) */
    private const array TIMES = [
        'regions.fx_update_time',
        'purchasing.suggestion_run_time',
        'production.daily_cutoff_time',
        'messaging.quiet_hours_start',
        'messaging.quiet_hours_end',
    ];

    /** @var list<string> brand pictures staff upload instead of typing a path; consumers read a path on the public disk */
    public const array BRAND_FILES = ['general.logo', 'general.logo_mail', 'general.footer_logo', 'general.owner_logo', 'general.owner_logo_dark', 'general.favicon', 'general.pwa_icon', 'seo.default_og_image', 'legal.etbis_badge_image'];

    private const string ICON_FILE = 'general.favicon';

    private const string APP_ICON = 'general.pwa_icon';

    /** @var list<string> tab icon formats that only the favicon accepts; the other pictures are resized or shared as images */
    private const array ICON_ONLY_MIMES = ['image/x-icon', 'image/vnd.microsoft.icon'];

    /** @var list<string> moments on the shop's own clock, stored as the text the admin sees */
    private const array DATE_TIMES = ['maintenance.expected_return_at', 'appearance.announcement_starts_at', 'appearance.announcement_ends_at'];

    private const string DATE_TIME_FORMAT = 'Y-m-d H:i';

    private const string TIME_FORMAT = 'H:i';

    public function __construct(private Locales $locales) {}

    public function component(string $key, string $label, bool $required, mixed $current): ?Component
    {
        if (in_array($key, self::BRAND_FILES, true)) {
            return $this->brandFile($key, $label, $required, $current);
        }

        if ($key === SettingsFieldValidator::BRAND_COLOUR_KEY) {
            // ADR-0765: a colour that white text cannot be read on is refused, with the reason next to the picker.
            return ColorPicker::make($key)->label($label)->required($required)->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($key): void {
                $message = app(SettingsFieldValidator::class)->message($key, $value);

                if ($message !== null) {
                    $fail($message);
                }
            });
        }

        if (in_array($key, self::TIMES, true)) {
            return TimePicker::make($key)->label($label)->required($required)->seconds(false)->native(false)->format(self::TIME_FORMAT)->displayFormat(self::TIME_FORMAT);
        }

        if (in_array($key, self::DATE_TIMES, true)) {
            return DateTimePicker::make($key)->label($label)->required($required)->seconds(false)->native(false)->format(self::DATE_TIME_FORMAT)
                // Stored as the text the admin sees (the shop's own clock, see ReturnMoment): no zone conversion.
                ->timezone(config()->string('app.timezone'));
        }

        $options = $this->options($key);

        if ($options === null) {
            return null;
        }

        if (is_string($current) && $current !== '' && ! array_key_exists($current, $options)) {
            $options[$current] = $current;
        }

        return Select::make($key)->label($label)->options($options)->required($required)->searchable()->native(false);
    }

    /**
     * A full web address typed earlier cannot be shown by an upload field (it would be lost on save), so it stays a text box until cleared.
     */
    private function brandFile(string $key, string $label, bool $required, mixed $current): ?Component
    {
        if (is_string($current) && preg_match('#^(https?:)?/#', $current) === 1) {
            return null;
        }

        $upload = FileUpload::make($key)->label($label)->required($required)
            ->saveUploadedFileUsing(static fn (TemporaryUploadedFile $file): string => app(BrandFileStore::class)->store($file))
            ->preventFilePathTampering(true, StoredFilePaths::allow($current))
            ->disk(config()->string('pwa.disk'))->directory(config()->string('uploads.brand_directory'))->visibility('public')
            ->acceptedFileTypes($key === self::ICON_FILE ? config()->array('uploads.brand_mimes') : array_values(array_diff(config()->array('uploads.brand_mimes'), self::ICON_ONLY_MIMES)))
            ->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes());

        return $key === self::APP_ICON ? $upload->aboveContent($this->iconInUse()) : $upload;
    }

    /** What the phone puts on its home screen right now (spec 076, PWA-R-04); above the field, since the slot below holds the hint. */
    private function iconInUse(): Image
    {
        return Image::make(static fn (): string => (string) app(PwaIcons::class)->maskableSrc(), (string) __('settings_form.app_icon_in_use'))
            ->imageSize('6rem')
            ->visible(static fn (): bool => app(PwaIcons::class)->maskableSrc() !== null);
    }

    /**
     * @return array<string, string>|null value => label; null when the setting is free text
     */
    public function options(string $key): ?array
    {
        return match ($key) {
            // The shop's clock is fixed (config/regional.php); there is nothing else to pick.
            'general.timezone' => [config()->string('regional.timezone') => config()->string('regional.timezone').' (UTC+03:00)'],
            'messaging.sms_provider' => $this->drivers($key, ['netgsm', 'fake']),
            'messaging.iys_provider' => $this->drivers($key, ['iys', 'fake']),
            'regions.fx_provider' => $this->drivers($key, array_keys(config()->array('fx.providers'))),
            'messaging.mail_spf_status', 'messaging.mail_dkim_status', 'messaging.mail_dmarc_status' => $this->drivers('messaging.mail_domain_state', ['ok', 'pending', 'missing']),
            'messaging.channel_fallback' => $this->drivers($key, ['next_channel', 'skip']),
            'seo.local_business_type' => array_combine(config()->array('seo.local_business_types'), config()->array('seo.local_business_types')),
            'regions.fx_rate_type' => $this->drivers($key, array_keys(config()->array('fx.evds.series'))),
            'integrations.ai_provider' => $this->drivers($key, array_keys(config()->array('ai.providers'))),
            'returns.return_fees' => $this->drivers($key, ['free', 'customer']),
            'legal.import_charges_payer' => $this->drivers($key, array_map(static fn (ImportChargesPayer $payer): string => $payer->value, ImportChargesPayer::cases())),
            'messaging.netgsm_mode', 'payments.iyzico_mode', 'payments.paytr_mode' => $this->drivers(self::LIVE_MODES, ['live', 'sandbox']),
            'backup.daily_type' => $this->drivers($key, array_map(static fn (BackupType $type): string => $type->value, BackupType::cases())),
            'automations.abandoned_cart_code_type' => $this->drivers($key, ['percent', 'fixed']),
            'documents.internal_locale', 'seo.x_default_locale' => $this->languages(),
            'shipping.sample_envelope_carrier' => app(CarrierNames::class)->selectable(),
            'regions.base_currency' => $this->currencies(),
            'regions.default_country', 'regions.default_phone_country', 'contact.address_country' => $this->countries(),
            'pricing.receipt_mounting' => app(MountingChoices::class)->options(),
            default => null,
        };
    }

    /**
     * @param  list<string>  $values
     * @return array<string, string>
     */
    private function drivers(string $group, array $values): array
    {
        // Test drivers never in production; the live mode of a provider only in production (ENT-08).
        $hidden = app()->isProduction() ? ['fake'] : ($group === self::LIVE_MODES ? [LiveMode::LIVE] : []);
        $values = array_values(array_diff($values, $hidden));

        return array_combine($values, array_map(static fn (string $value): string => self::label($group, $value), $values));
    }

    private static function label(string $group, string $value): string
    {
        $key = 'settings_choices.'.str_replace('.', '_', $group).'.'.$value;
        $text = __($key);

        return $text === $key ? $value : $text;
    }

    /**
     * @return array<string, string>
     */
    private function languages(): array
    {
        return $this->locales->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => $locale->name.' ('.$locale->code.')'])->all();
    }

    /**
     * @return array<string, string>
     */
    private function currencies(): array
    {
        return Currency::query()->where('is_active', true)->orderBy('code')->get()->mapWithKeys(static fn (Currency $currency): array => [$currency->code => $currency->code.' '.$currency->symbol])->all();
    }

    /**
     * @return array<string, string>
     */
    private function countries(): array
    {
        return Country::query()->where('is_active', true)->orderBy('sort_order')->orderBy('code')->pluck('code', 'code')->all();
    }
}
