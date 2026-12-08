<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Enums\MenuLinkKind;
use App\Enums\MenuLocation;
use App\Exceptions\Menu\MenuException;
use App\Models\Category;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Cache\CacheVersions;
use App\Services\Content\InternalLinks;
use App\Services\Content\LinkTarget;
use App\Services\Media\MediaPicker;
use App\Services\Media\MediaUsage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Saves the items of one menu in a single transaction: the old items are replaced by the submitted tree (two levels at most,
 * every item points at exactly one valid target). The ordering of the submitted rows is the storefront ordering.
 */
final readonly class MenuEditor
{
    private const int URL_LENGTH = 2048;

    private const int LABEL_LENGTH = 100;

    private const int LEVELS = 2;

    private const int AUDITED_ITEMS = 100;

    public function __construct(private AuditLogger $audit, private CacheVersions $versions, private InternalLinks $links) {}

    /**
     * @param  array<mixed>  $items  label, link_kind, target column values, icon_key, opens_new_tab, children
     * @param  string|null  $seen  the tree version the editor opened; null skips the comparison
     *
     * @throws MenuException
     */
    public function save(MenuLocation $location, string $locale, array $items, User $actor, ?Menu $menu = null, ?string $seen = null): Menu
    {
        $items = array_values($items);

        if ($location->maxItems() !== null && count($items) > $location->maxItems()) {
            throw MenuException::tooManyItems($location->maxItems());
        }

        $rows = $this->validated($location, $this->canonicalUrls($items, $locale));

        $previous = [];
        $saved = DB::transaction(function () use ($menu, $location, $locale, $rows, $seen, &$previous): Menu {
            if (! $menu instanceof Menu) {
                if (Menu::query()->where('location_key', $location->value)->where('locale', $locale)->exists()) {
                    throw MenuException::duplicate();
                }

                $menu = Menu::query()->create(['location_key' => $location->value, 'locale' => $locale]);
            }

            // The menu row is locked first, so two saves compare one after the other.
            Menu::query()->whereKey($menu->id)->lockForUpdate()->first();

            if ($seen !== null && $seen !== $this->version($menu)) {
                throw MenuException::changedElsewhere();
            }

            $previous = array_slice($this->tree($menu), 0, self::AUDITED_ITEMS);
            $menu->items()->delete();

            foreach ($rows as $order => $row) {
                $parent = new MenuItem($row['values'] + ['menu_id' => $menu->id, 'sort_order' => $order]);
                $parent->save();

                foreach ($row['children'] as $childOrder => $child) {
                    new MenuItem($child + ['menu_id' => $menu->id, 'parent_id' => $parent->id, 'sort_order' => $childOrder])->save();
                }
            }

            app(MediaUsage::class)->sync($menu, 'items', array_values(array_filter(array_map(static fn (mixed $id): int => (int) $id, $menu->items()->pluck('picture_media_id')->all()))));
            $menu->touch();

            return $menu;
        });

        $this->versions->bump(CacheVersions::MENU);
        $this->versions->bump(CacheVersions::PAGE);
        $this->audit->record('content', 'menu_saved', 'Menu saved', ['location' => $location->value, 'locale' => $locale, 'items' => count($rows), 'previous' => $previous], $saved, $actor);

        return $saved;
    }

    /**
     * A fingerprint of the stored tree, to tell whether somebody else saved since the form was opened.
     */
    public function version(Menu $menu): string
    {
        return hash('sha256', (string) json_encode($this->tree($menu)));
    }

    /**
     * @return list<array<string, mixed>> the stored items in storefront order, without row ids and times
     */
    private function tree(Menu $menu): array
    {
        $items = DB::table('menu_items')->where('menu_id', $menu->id)->orderBy('sort_order')->orderBy('id')->get();
        $positions = $items->pluck('label', 'id');

        return array_values($items->map(static fn (stdClass $item): array => [
            'under' => $item->parent_id === null ? null : $positions->get($item->parent_id), 'label' => $item->label, 'kind' => $item->link_kind,
            'target' => $item->url ?? $item->route_key ?? $item->product_id ?? $item->category_id ?? $item->page_id ?? $item->post_id,
            'icon' => $item->icon_key, 'new_tab' => (bool) $item->opens_new_tab, 'order' => (int) $item->sort_order,
            'picture' => $item->picture_media_id, 'wide' => (bool) $item->is_wide,
        ])->all());
    }

    /**
     * Links to this site are stored in their canonical form (URL-68) before they are validated.
     *
     * @param  array<mixed>  $items
     * @return list<mixed>
     */
    private function canonicalUrls(array $items, string $locale): array
    {
        return array_values(array_map(function (mixed $item) use ($locale): mixed {
            if (! is_array($item)) {
                return $item;
            }

            if (is_string($item['url'] ?? null)) {
                $item['url'] = $this->links->canonical($item['url'], $locale);
            }

            if (is_array($item['children'] ?? null)) {
                $item['children'] = $this->canonicalUrls($item['children'], $locale);
            }

            return $item;
        }, $items));
    }

    /**
     * @param  list<mixed>  $items
     * @return list<array{values: array<string, mixed>, children: list<array<string, mixed>>}>
     */
    private function validated(MenuLocation $location, array $items): array
    {
        $rows = [];

        foreach ($items as $index => $item) {
            $position = $index + 1;
            $item = (array) $item;
            $children = array_values((array) ($item['children'] ?? []));

            if ($children !== [] && ! $location->allowsChildren()) {
                throw MenuException::childrenNotAllowed($position);
            }

            $row = ['values' => $this->values($location, $item, $position), 'children' => []];

            foreach ($children as $child) {
                $child = (array) $child;

                if (array_filter((array) ($child['children'] ?? [])) !== []) {
                    throw MenuException::tooDeep($position, self::LEVELS);
                }

                $row['children'][] = $this->values($location, $child, $position);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function values(MenuLocation $location, array $item, int $position): array
    {
        $label = trim((string) ($item['label'] ?? ''));

        if ($label === '' || mb_strlen($label) > self::LABEL_LENGTH) {
            throw MenuException::labelRequired($position, self::LABEL_LENGTH);
        }

        $kind = MenuLinkKind::tryFrom((string) ($item['link_kind'] ?? ''));

        if (! $kind instanceof MenuLinkKind) {
            throw MenuException::invalidKind($position);
        }

        $picture = $item['picture_media_id'] ?? null;

        if (filled($picture) && (! is_numeric($picture) || ! app(MediaPicker::class)->accepts((int) $picture))) {
            throw MenuException::targetMissing($position);
        }

        $values = ['label' => $label, 'link_kind' => $kind->value, 'opens_new_tab' => (bool) ($item['opens_new_tab'] ?? false), 'icon_key' => null,
            'picture_media_id' => filled($picture) ? (int) $picture : null, 'is_wide' => (bool) ($item['is_wide'] ?? false)]
            + array_fill_keys(['product_id', 'category_id', 'page_id', 'post_id', 'route_key', 'url'], null);
        $values[$kind->column()] = $this->target($kind, $item[$kind->column()] ?? null, $position);

        if ($location === MenuLocation::MobileTab) {
            $icon = (string) ($item['icon_key'] ?? '');

            if (! in_array($icon, (array) config('menus.tab_icons'), true)) {
                throw MenuException::iconRequired($position);
            }

            $values['icon_key'] = $icon;
        }

        return $values;
    }

    private function target(MenuLinkKind $kind, mixed $value, int $position): int|string
    {
        if ($value === null || $value === '') {
            throw MenuException::targetMissing($position);
        }

        return match ($kind) {
            MenuLinkKind::Product => $this->existing(Product::class, $value, $position),
            MenuLinkKind::Category => $this->existing(Category::class, $value, $position),
            MenuLinkKind::Page => $this->existing(Page::class, $value, $position),
            MenuLinkKind::Post => $this->existing(Post::class, $value, $position),
            MenuLinkKind::Route => in_array($value, (array) config('menus.routes'), true) ? (string) $value : throw MenuException::targetMissing($position),
            MenuLinkKind::Url => $this->safeUrl((string) $value, $position),
        };
    }

    /**
     * @param  class-string<Model>  $model
     */
    private function existing(string $model, mixed $id, int $position): int
    {
        $valid = is_int($id) || (is_string($id) && ctype_digit($id));

        return $valid && $model::query()->whereKey((int) $id)->exists() ? (int) $id : throw MenuException::targetMissing($position);
    }

    /**
     * Only same-site paths, https addresses and the placeholder; anything else (javascript:, data:, http:, protocol-relative) is refused.
     */
    private function safeUrl(string $url, int $position): string
    {
        $url = trim($url);

        // A link whose page does not exist yet is stored as the bare placeholder (ADR-0745).
        if ($url === LinkTarget::PLACEHOLDER) {
            return $url;
        }

        $local = str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\');
        $secure = str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;

        if (mb_strlen($url) > self::URL_LENGTH || ! $local && ! $secure || preg_match('/[\x00-\x20]/', $url) === 1) {
            throw MenuException::unsafeUrl($position);
        }

        return LinkTarget::normalise($url);
    }
}
