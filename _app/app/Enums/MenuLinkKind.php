<?php

declare(strict_types=1);

namespace App\Enums;

enum MenuLinkKind: string
{
    case Product = 'product';
    case Category = 'category';
    case Page = 'page';
    case Post = 'post';
    case Route = 'route';
    case Url = 'url';

    /**
     * The `menu_items` column that holds the target of this kind.
     */
    public function column(): string
    {
        return match ($this) {
            self::Product => 'product_id',
            self::Category => 'category_id',
            self::Page => 'page_id',
            self::Post => 'post_id',
            self::Route => 'route_key',
            self::Url => 'url',
        };
    }
}
