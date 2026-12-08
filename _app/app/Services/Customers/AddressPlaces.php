<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\District;
use App\Models\Province;
use App\Services\Localization\TurkishText;
use App\Settings\RegionSettings;
use Collator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The home country's province and district lists of the address forms (MUS-74, MUS-75): in Turkish alphabetical order, and searched
 * by folded text so "istanbul" finds "İstanbul".
 */
final readonly class AddressPlaces
{
    private const string SORT_LOCALE = 'tr_TR';

    public function __construct(private RegionSettings $regions, private TurkishText $text) {}

    /**
     * @return array<int, string> id => name
     */
    public function provinces(?string $search = null): array
    {
        return $this->sorted(Province::query()->where('country_code', $this->regions->default_country)->where('is_active', true)
            ->when($search !== null, fn ($query) => $query->where('name_folded', 'like', $this->pattern((string) $search)))
            ->pluck('name', 'id')->all());
    }

    /**
     * @return array<int, string> id => name
     */
    public function districts(int $provinceId, ?string $search = null): array
    {
        return $this->sorted(District::query()->where('province_id', $provinceId)->where('is_active', true)
            ->when($search !== null, fn ($query) => $query->where('name_folded', 'like', $this->pattern((string) $search)))
            ->pluck('name', 'id')->all());
    }

    /**
     * Districts whose own or province name holds every word of the text, for the "type a district" box of the address forms
     * (MUS-75): names starting with the first word come first, then the Turkish alphabet.
     *
     * @return list<array{value: string, label: string}> value is the district id, label "district, province"
     */
    public function search(string $query): array
    {
        $folded = $this->text->fold($query);

        if (mb_strlen($folded) < config()->integer('store.place_search.min_length')) {
            return [];
        }

        $words = explode(' ', $folded);
        $builder = District::query()->with('province')->where('is_active', true)
            ->whereHas('province', fn (Builder $province) => $province->where('country_code', $this->regions->default_country)->where('is_active', true));

        foreach ($words as $word) {
            $pattern = $this->pattern($word);
            $builder->where(fn (Builder $either) => $either->where('name_folded', 'like', $pattern)->orWhereHas('province', fn (Builder $province) => $province->where('name_folded', 'like', $pattern)));
        }

        $collator = new Collator(self::SORT_LOCALE);

        return array_values($builder->get()
            ->map(static fn (District $district): array => ['value' => (string) $district->id, 'label' => $district->name.', '.$district->province?->name, 'prefixed' => str_starts_with($district->name_folded, $words[0])])
            ->sort(static fn (array $first, array $second): int => $second['prefixed'] <=> $first['prefixed'] ?: (int) $collator->compare($first['label'], $second['label']))
            ->take(config()->integer('store.place_search.limit'))
            ->map(static fn (array $place): array => ['value' => $place['value'], 'label' => $place['label']])
            ->all());
    }

    /**
     * The province and district of an active district of the home country.
     *
     * @return array{province: int, district: int}|null
     */
    public function placeOfDistrict(int $districtId): ?array
    {
        $district = District::query()->where('is_active', true)
            ->whereHas('province', fn (Builder $province) => $province->where('country_code', $this->regions->default_country)->where('is_active', true))
            ->find($districtId);

        return $district instanceof District ? ['province' => $district->province_id, 'district' => $district->id] : null;
    }

    private function pattern(string $search): string
    {
        return '%'.addcslashes($this->text->fold($search), '%_\\').'%';
    }

    /**
     * @param  array<int|string, mixed>  $names
     * @return array<int, string>
     */
    private function sorted(array $names): array
    {
        $sorted = [];

        foreach ($names as $id => $name) {
            $sorted[(int) $id] = (string) $name;
        }

        new Collator(self::SORT_LOCALE)->asort($sorted);

        return $sorted;
    }
}
