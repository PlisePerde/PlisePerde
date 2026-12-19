<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\LengthUnit;
use App\Enums\ProductType;
use App\Filament\Schemas\EnumOptions;
use App\Models\Product;
use App\Models\Province;
use App\Services\Localization\Locales;
use App\Services\Localization\TurkishText;
use App\Services\Media\MediaPicker;
use App\Services\Services\DistrictChoices;
use App\Services\Shipping\CarrierNames;
use App\Settings\SecuritySettings;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use ResourceBundle;

/**
 * Pickers for settings that hold record ids or code lists, so staff never type a product id, a plate code or a carrier code.
 * A stored value that no longer has a record stays selectable, so saving the page never drops it silently.
 */
final readonly class SettingsPickerFields
{
    private const string HOME_COUNTRY = 'TR';

    /** @var list<string> settings that hold ISO country codes picked from every country in the world */
    private const array COUNTRY_LISTS = ['general.dealer_extra_countries', 'general.dealer_featured_countries'];

    /** @var list<string> two-letter codes ICU names that are groupings or placeholders, not countries */
    private const array NOT_COUNTRIES = ['EU', 'EZ', 'UN', 'ZZ', 'QO', 'XA', 'XB'];

    private const string SCREENSHOTS = 'general.pwa_screenshots';

    private const string GUARANTEE_NOTICE = 'legal.guarantee_notice_media_ids';

    /** @var list<string> integer settings that hold one library picture (ADR-0822) */
    private const array PICTURES = ['catalog.default_product_media_id', 'catalog.default_category_media_id'];

    public function __construct(private Locales $locales) {}

    /**
     * The picker of an integer setting that points at a record, or null for a plain number.
     */
    public function record(string $key, string $label, bool $required, mixed $current): ?Component
    {
        if (in_array($key, self::PICTURES, true)) {
            return $this->picture($key, $label);
        }

        $options = match ($key) {
            'services.installation_product_id', 'services.measurement_product_id' => $this->serviceProducts(),
            default => null,
        };

        if ($options === null) {
            return null;
        }

        if (is_int($current) && ! array_key_exists($current, $options)) {
            $options[$current] = '#'.$current;
        }

        return Select::make($key)->label($label)->options($options)->required($required)->searchable()->native(false);
    }

    /**
     * The picker of a list setting with a known set of values, or null when the list is free.
     */
    public function list(string $key, string $label, mixed $current): ?Component
    {
        if ($key === self::SCREENSHOTS) {
            return $this->screenshots($key, $label, $current);
        }

        if ($key === 'appearance.payment_mark_media_ids') {
            // Files are picked from the library, in the order they are chosen.
            return Select::make($key)->label($label)->multiple()->reorderable()->searchable()->native(false)
                ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
                ->getOptionLabelsUsing(static fn (array $values): array => collect($values)->mapWithKeys(static fn (mixed $value): array => [(int) $value => app(MediaPicker::class)->label($value) ?? '#'.$value])->all());
        }

        if ($key === 'catalog.listing_sorts') {
            // The order they are picked in is the order the lists offer them.
            return Select::make($key)->label($label)->multiple()->reorderable()->native(false)
                ->options(array_combine($sorts = array_values(array_map(strval(...), config()->array('listing.sorts'))), array_map(static fn (string $sort): string => (string) __('listing.sorts.'.$sort), $sorts)));
        }

        if ($key === self::GUARANTEE_NOTICE) {
            return $this->picturePerLanguage($key, $label);
        }

        if ($key === SettingsFieldValidator::EXCLUDED_DISTRICTS_KEY) {
            return $this->districts($key, $label);
        }

        if (in_array($key, self::COUNTRY_LISTS, true)) {
            // Countries are found by name; the order they are picked in is the order the dealership page shows them.
            return Select::make($key)->label($label)->options($this->worldCountries())->multiple()->reorderable()->searchable()->native(false);
        }

        $options = match ($key) {
            'services.service_provinces' => $this->provinces(),
            'payments.cash_on_delivery_product_types' => EnumOptions::for(ProductType::class),
            'shipping.enabled_carriers' => $this->carriers(),
            'seo.indexable_locales' => $this->languages(),
            'catalog.size_units' => [LengthUnit::Millimetre->value => 'mm', LengthUnit::Inch->value => 'inch'],
            default => null,
        };

        if ($options === null) {
            return null;
        }

        foreach (is_array($current) ? $current : [] as $value) {
            if ((is_int($value) || is_string($value)) && ! array_key_exists($value, $options)) {
                $options[$value] = (string) $value;
            }
        }

        return $key === 'services.service_provinces'
            ? Select::make($key)->label($label)->options($options)->multiple()->searchable()->native(false)
            : CheckboxList::make($key)->label($label)->options($options)->columns(['default' => 1, 'sm' => 2]);
    }

    /**
     * One library picture per active language.
     */
    private function picturePerLanguage(string $key, string $label): Fieldset
    {
        return Fieldset::make($label)->contained(false)->columnSpanFull()->schema(array_values($this->locales->active()->map(static fn ($locale): Select => Select::make($key.'.'.$locale->code)
            ->label($locale->name)->searchable()->native(false)
            ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value)))->all()));
    }

    /**
     * One picture of the library; only an image that is not in the bin is saved.
     */
    private function picture(string $key, string $label): Select
    {
        return Select::make($key)->label($label)->searchable()->native(false)
            ->getSearchResultsUsing(static fn (string $search): array => app(MediaPicker::class)->search($search))
            ->getOptionLabelUsing(static fn (mixed $value): ?string => app(MediaPicker::class)->label($value))
            ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && ! app(MediaPicker::class)->accepts((int) $value)) {
                    $fail((string) __('settings_form.media_not_image'));
                }
            });
    }

    /**
     * Districts are found by name and shown with their province; the setting keeps their official codes.
     */
    private function districts(string $key, string $label): Select
    {
        return Select::make($key)->label($label)->multiple()->searchable()->native(false)
            ->getSearchResultsUsing(static fn (string $search): array => DistrictChoices::search($search))
            ->getOptionLabelsUsing(static fn (array $values): array => DistrictChoices::labels(array_values(array_map(strval(...), $values))));
    }

    /**
     * The pictures the install sheet of the browser shows (PWA-31); whether one is for phones or wide screens is read from its shape.
     */
    private function screenshots(string $key, string $label, mixed $current): FileUpload
    {
        return FileUpload::make($key)->label($label)->multiple()->reorderable()->maxFiles(config()->integer('pwa.max_screenshots'))
            ->disk(config()->string('pwa.disk'))->directory(config()->string('pwa.screenshot_folder'))->visibility('public')
            ->acceptedFileTypes(config()->array('pwa.screenshot_mimes'))
            ->preventFilePathTampering(true, StoredFilePaths::allow($current))
            ->maxSize(app(SecuritySettings::class)->uploadFieldLimitKilobytes());
    }

    /**
     * @return array<int, string> product id => name in the default language
     */
    private function serviceProducts(): array
    {
        $locale = $this->locales->default()->code;

        return Product::query()->with('translations')->where('type', ProductType::Service)->orderBy('id')->get()
            ->mapWithKeys(static fn (Product $product): array => [$product->id => (string) ($product->translated('name', $locale) ?? $product->public_id)])
            ->all();
    }

    /**
     * @return array<int, string> plate code as the integer the setting stores => province name
     */
    private function provinces(): array
    {
        return Province::query()->where('country_code', self::HOME_COUNTRY)->orderBy('sort_order')->orderBy('official_code')->get()
            ->mapWithKeys(static fn (Province $province): array => [(int) $province->official_code => $province->name])
            ->all();
    }

    /**
     * @return array<string, string> carrier code => name
     */
    private function carriers(): array
    {
        return app(CarrierNames::class)->selectable();
    }

    /**
     * Every country ICU names, in the panel language, sorted the Turkish way; the setting keeps the two-letter code.
     *
     * @return array<string, string> ISO code => name
     */
    private function worldCountries(): array
    {
        $locale = $this->locales->default()->code;
        $bundle = ResourceBundle::create($locale, 'ICUDATA-region')?->get('Countries');
        $names = [];

        foreach ($bundle instanceof ResourceBundle ? $bundle : [] as $code => $name) {
            if (is_string($code) && preg_match('/^[A-Z]{2}$/', $code) === 1 && ! in_array($code, self::NOT_COUNTRIES, true) && is_string($name)) {
                $names[$code] = $name;
            }
        }

        return app(TurkishText::class)->sortLabels($names, $locale);
    }

    /**
     * @return array<string, string>
     */
    private function languages(): array
    {
        return $this->locales->active()->mapWithKeys(static fn ($locale): array => [(string) $locale->code => $locale->name.' ('.$locale->code.')'])->all();
    }
}
