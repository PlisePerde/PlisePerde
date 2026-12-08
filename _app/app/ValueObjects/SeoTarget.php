<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * What a `seo_metadata` row belongs to: one target column and its value (SCN-03).
 */
final readonly class SeoTarget
{
    public const string ROUTE_HOME = 'home';

    public const string ROUTE_BLOG_INDEX = 'blog_index';

    /** @var list<string> the fixed routes that carry their own SEO fields */
    public const array ROUTES = [self::ROUTE_HOME, self::ROUTE_BLOG_INDEX];

    private function __construct(public string $column, public int|string $value, public string $pageType) {}

    public static function of(Model $model): self
    {
        $key = $model->getKey();
        if (! is_int($key)) {
            throw new InvalidArgumentException('A model without an integer key has no SEO fields: '.$model::class);
        }

        return match (true) {
            $model instanceof Product => new self('product_id', $key, 'product'),
            $model instanceof Category => new self('category_id', $key, 'category'),
            $model instanceof Page => new self('page_id', $key, 'page'),
            $model instanceof Post => new self('post_id', $key, 'blog-post'),
            default => throw new InvalidArgumentException('No SEO fields for '.$model::class),
        };
    }

    public static function route(string $routeKey): self
    {
        return match ($routeKey) {
            self::ROUTE_HOME => new self('route_key', $routeKey, 'home'),
            self::ROUTE_BLOG_INDEX => new self('route_key', $routeKey, 'blog'),
            default => throw new InvalidArgumentException('Unknown SEO route '.$routeKey),
        };
    }

    public function key(): string
    {
        return $this->column.':'.$this->value;
    }
}
