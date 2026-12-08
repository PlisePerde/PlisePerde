<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MenuLinkKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A link of a menu; exactly one target column is filled, chosen by `link_kind`.
 *
 * @property int $id
 * @property int $menu_id
 * @property int|null $parent_id
 * @property string $label
 * @property MenuLinkKind $link_kind
 * @property int|null $product_id
 * @property int|null $category_id
 * @property int|null $page_id
 * @property int|null $post_id
 * @property string|null $route_key
 * @property string|null $url
 * @property string|null $icon_key
 * @property bool $opens_new_tab
 * @property int|null $picture_media_id
 * @property bool $is_wide
 * @property int $sort_order
 */
#[Fillable(['menu_id', 'parent_id', 'label', 'link_kind', 'product_id', 'category_id', 'page_id', 'post_id', 'route_key', 'url', 'icon_key', 'opens_new_tab', 'sort_order', 'picture_media_id', 'is_wide'])]
final class MenuItem extends Model
{
    protected function casts(): array
    {
        return ['link_kind' => MenuLinkKind::class, 'opens_new_tab' => 'boolean'];
    }
}
