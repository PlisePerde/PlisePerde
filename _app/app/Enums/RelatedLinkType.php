<?php

declare(strict_types=1);

namespace App\Enums;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

/**
 * The kinds of page a related link starts from or points to (ADR-0789): the stored `source_type` / `target_type` values.
 */
enum RelatedLinkType: string
{
    case Product = 'product';
    case Category = 'category';
    case Page = 'page';
    case Post = 'post';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }

    /**
     * @return class-string<Model>
     */
    public function model(): string
    {
        return match ($this) {
            self::Product => Product::class,
            self::Category => Category::class,
            self::Page => Page::class,
            self::Post => Post::class,
        };
    }

    public static function forModel(Model $model): ?self
    {
        foreach (self::cases() as $type) {
            if ($model::class === $type->model()) {
                return $type;
            }
        }

        return null;
    }
}
