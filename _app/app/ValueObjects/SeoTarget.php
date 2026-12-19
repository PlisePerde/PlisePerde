<?php

declare(strict_types=1);

namespace App\ValueObjects;

use App\Models\Category;
use App\Models\LegalDocument;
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

    public const string LEGAL_PREFIX = 'legal:';

    public const string STORE_PAGE_PREFIX = 'page:';

    /** @var list<string> the code-defined storefront pages (config/store_pages.php) whose search texts are kept per language like a fixed route */
    public const array STORE_PAGES = ['contact', 'site-map', 'appointment.request', 'favorites', 'compare', 'cookie.preferences', 'privacy.request'];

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
            $model instanceof Product => self::product($key),
            $model instanceof Category => new self('category_id', $key, 'category'),
            $model instanceof Page => new self('page_id', $key, 'page'),
            $model instanceof Post => new self('post_id', $key, 'blog-post'),
            $model instanceof LegalDocument => self::legal($model->code_key),
            default => throw new InvalidArgumentException('No SEO fields for '.$model::class),
        };
    }

    /**
     * The target of a product known only by its id, for lists that read many rows at once.
     */
    public static function product(int $productId): self
    {
        return new self('product_id', $productId, 'product');
    }

    /**
     * A public legal text (policy or contract) or the page that gathers a group of them. Its fields are kept on the fixed-route
     * column under `legal:{code}`, because the texts themselves live in `legal_documents`, not in `pages`.
     */
    public static function legal(string $code): self
    {
        return new self('route_key', self::LEGAL_PREFIX.$code, 'legal');
    }

    /**
     * A storefront page that is defined in code (contact, site map, appointment, dealer application).
     */
    public static function storePage(string $storePage): self
    {
        return self::route(self::STORE_PAGE_PREFIX.$storePage);
    }

    public static function route(string $routeKey): self
    {
        return match ($routeKey) {
            self::ROUTE_HOME => new self('route_key', $routeKey, 'home'),
            self::ROUTE_BLOG_INDEX => new self('route_key', $routeKey, 'blog'),
            default => str_starts_with($routeKey, self::STORE_PAGE_PREFIX) && in_array(substr($routeKey, strlen(self::STORE_PAGE_PREFIX)), self::STORE_PAGES, true)
                ? new self('route_key', $routeKey, 'page')
                : throw new InvalidArgumentException('Unknown SEO route '.$routeKey),
        };
    }

    public function key(): string
    {
        return $this->column.':'.$this->value;
    }
}
