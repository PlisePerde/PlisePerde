<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Exceptions\Content\PageException;
use App\Models\District;
use App\Models\Page;
use App\Models\ServiceRegion;
use App\Models\User;
use App\Services\Regions\ProvinceNeighbours;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the region row of a service region page next to its CMS page (spec 080): the level, the place name, the parent, the
 * reference-data rows, the delivery time and, for a province, the provinces it borders. It only checks what the database cannot say by itself (a region is not its own
 * parent, a district belongs to the province it names); the page text, address and status are saved by PageEditor.
 */
final readonly class ServiceRegionEditor
{
    private const int DEFAULT_MIN_DAYS = 3;

    private const int DEFAULT_MAX_DAYS = 7;

    public function __construct(private PageEditor $pages, private ProvinceNeighbours $neighbours) {}

    /**
     * Saves a region page and its region row in one transaction; a new page is always a region page, never a second hub.
     *
     * @param  array<string, mixed>  $data  the page form data and `region` (see `sync`)
     *
     * @throws PageException
     */
    public function save(?Page $page, array $data, User $actor, ?string $seen = null): Page
    {
        return DB::transaction(function () use ($page, $data, $actor, $seen): Page {
            $saved = $this->pages->save($page, $page instanceof Page ? $data : [...$data, 'kind' => Page::KIND_SERVICE_REGION], $actor, $seen);

            if ($saved->kind === Page::KIND_SERVICE_REGION) {
                $this->sync($saved, (array) ($data['region'] ?? []));
            }

            return $saved;
        });
    }

    /**
     * @param  array<string, mixed>  $data  level, place_name, parent_page_id, province_id, district_id, delivery_min_days, delivery_max_days, sort_order and, for a province, neighbour_province_ids
     *
     * @throws PageException
     */
    public function sync(Page $page, array $data): ServiceRegion
    {
        if ($page->kind !== Page::KIND_SERVICE_REGION) {
            throw new \InvalidArgumentException('Only a service region page has a region row.');
        }

        $level = (string) ($data['level'] ?? ServiceRegion::LEVEL_PROVINCE);
        $parentId = $this->id($data['parent_page_id'] ?? null);
        $provinceId = $this->id($data['province_id'] ?? null);
        $districtId = $this->id($data['district_id'] ?? null);
        $min = (int) ($data['delivery_min_days'] ?? self::DEFAULT_MIN_DAYS);
        $max = (int) ($data['delivery_max_days'] ?? self::DEFAULT_MAX_DAYS);
        $place = trim((string) ($data['place_name'] ?? ''));

        $refusal = match (true) {
            ! in_array($level, ServiceRegion::LEVELS, true) => 'region_level',
            $place === '' => 'region_place',
            $parentId === $page->id => 'region_parent',
            $parentId !== null && ! Page::query()->whereKey($parentId)->where('kind', Page::KIND_SERVICE_REGION)->exists() => 'region_parent',
            $districtId !== null && $provinceId === null => 'region_district',
            $districtId !== null && ! District::query()->whereKey($districtId)->where('province_id', $provinceId)->exists() => 'region_district',
            $min < 1 || $max < $min => 'region_delivery',
            default => null,
        };

        if ($refusal !== null) {
            throw PageException::region($refusal);
        }

        if ($level === ServiceRegion::LEVEL_PROVINCE && $provinceId !== null && is_array($data['neighbour_province_ids'] ?? null)) {
            $this->neighbours->sync($provinceId, array_values(array_filter(array_map($this->id(...), $data['neighbour_province_ids']))));
        }

        return ServiceRegion::query()->updateOrCreate(['page_id' => $page->id], [
            'parent_page_id' => $parentId, 'level' => $level, 'place_name' => $place, 'province_id' => $provinceId, 'district_id' => $districtId,
            'delivery_min_days' => $min, 'delivery_max_days' => $max, 'sort_order' => max(0, (int) ($data['sort_order'] ?? 0)),
        ]);
    }

    private function id(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }
}
