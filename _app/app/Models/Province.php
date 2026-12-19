<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Reference data (plate code in official_code); rows are deactivated, never deleted.
 *
 * @property int $id
 * @property string $country_code
 * @property string $official_code
 * @property string $name
 * @property string $name_folded
 * @property int $sort_order
 * @property bool $is_active
 */
#[Fillable(['country_code', 'official_code', 'name', 'name_folded', 'sort_order', 'is_active'])]
final class Province extends Model
{
    private const int PLATE_CODE_DIGITS = 2;

    #[\Override]
    protected $table = 'provinces';

    /**
     * The stored `official_code` spelling of plate codes kept as integers (`services.service_provinces`): Adana is 1 in the
     * setting and "01" in the table, so a plain string cast would miss the nine provinces below 10.
     *
     * @param  array<int|string, mixed>  $plateCodes
     * @return list<string>
     */
    public static function officialCodes(array $plateCodes): array
    {
        return array_values(array_map(static fn (mixed $code): string => str_pad((string) (is_numeric($code) ? (int) $code : 0), self::PLATE_CODE_DIGITS, '0', STR_PAD_LEFT), $plateCodes));
    }

    /**
     * The names of the active provinces among these plate codes, in the order of the list: the owner sets that order in the service settings.
     *
     * @param  array<int|string, mixed>  $plateCodes
     * @return list<string>
     */
    public static function namesInOrder(array $plateCodes): array
    {
        $codes = self::officialCodes($plateCodes);
        $names = self::query()->whereIn('official_code', $codes)->where('is_active', true)->pluck('name', 'official_code')->all();

        return array_values(array_filter(array_map(static fn (string $code): string => (string) ($names[$code] ?? ''), $codes)));
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return HasMany<District, $this>
     */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    /**
     * @return array<int, string> active provinces of a country, id => name, in the official order
     */
    public static function optionsOf(string $countryCode): array
    {
        return self::query()->where('country_code', $countryCode)->where('is_active', true)->orderBy('sort_order')->pluck('name', 'id')->all();
    }

    /**
     * @return Collection<int, self> every active province, by name
     */
    public static function activeByName(): Collection
    {
        return self::query()->where('is_active', true)->orderBy('name_folded')->get();
    }
}
