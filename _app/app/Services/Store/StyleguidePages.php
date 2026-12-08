<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;

/**
 * Every page, error, mail and document of the shop as a link for the styleguide, so one screen reaches all of them.
 */
final class StyleguidePages
{
    /** Route names of the storefront pages that need no data to open. */
    private const array STATIC_ROUTES = [
        'home', 'search', 'blog', 'contact', 'cart', 'checkout', 'compare', 'favorites', 'finder', 'samples',
        'appointment.request', 'dealer.application', 'order.lookup', 'privacy.request', 'cookie.preferences', 'review.access',
        'store.reviews', 'site-map', 'pwa.offline',
        'legal.privacy_policy.tr', 'legal.kvkk_notice.tr', 'legal.cookie_policy.tr', 'legal.distance_sales_contract.tr',
        'legal.preliminary_information_form.tr', 'legal.return_policy.tr', 'legal.delivery_policy.tr', 'legal.terms_of_use.tr',
        'legal.imprint.tr',
    ];

    /** Status codes the styleguide can raise to show an error page. */
    public const array ERROR_CODES = [401, 403, 404, 410, 419, 429, 500, 503];

    /**
     * @return list<array{label: string, url: string}>
     */
    public function storefront(): array
    {
        $links = [];

        foreach (self::STATIC_ROUTES as $name) {
            if (Route::has($name)) {
                $links[] = ['label' => $name, 'url' => route($name, absolute: false)];
            }
        }

        return $links;
    }

    /**
     * One link per page of the content kinds, each as the visitor's first-locale address.
     *
     * @return array<string, list<array{label: string, url: string}>>
     */
    public function content(): array
    {
        return [
            'Category' => $this->slugs('category_id', Category::class, 20),
            'Product' => $this->slugs('product_id', Product::class, 60),
            'Page' => $this->slugs('page_id', Page::class, 20),
            'Blog post' => $this->slugs('post_id', Post::class, 60),
        ];
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    public function errors(): array
    {
        return array_map(static fn (int $code): array => ['label' => (string) $code, 'url' => '/_styleguide/errors/'.$code.'/'], self::ERROR_CODES);
    }

    /**
     * @return array<string, list<array{label: string, url: string}>> the pages of each Filament panel that need no record
     */
    public function panels(): array
    {
        $panels = ['Admin panel' => [], 'Customer panel' => []];

        foreach (Route::getRoutes()->getRoutesByMethod()['GET'] ?? [] as $route) {
            $name = (string) $route->getName();

            if (! str_starts_with($name, 'filament.') || str_contains($route->uri(), '{')) {
                continue;
            }

            $title = str_starts_with($name, 'filament.admin.') ? 'Admin panel' : 'Customer panel';
            $panels[$title][] = ['label' => (string) preg_replace('/^filament\.(admin|customer)\./', '', $name), 'url' => '/'.ltrim($route->uri(), '/')];
        }

        foreach ($panels as &$links) {
            usort($links, static fn (array $a, array $b): int => $a['label'] <=> $b['label']);
        }

        return $panels;
    }

    /**
     * @return list<string> the HTML mail templates (the plain-text twins are not listed)
     */
    public function mailTemplates(): array
    {
        return $this->templates('mail', static fn (string $name): bool => ! str_ends_with($name, '-text'));
    }

    /**
     * @return list<string>
     */
    public function pdfTemplates(): array
    {
        return $this->templates('pdf');
    }

    /**
     * @param  class-string  $model
     * @return list<array{label: string, url: string}>
     */
    private function slugs(string $column, string $model, int $limit): array
    {
        $links = [];
        $rows = Slug::query()->whereNotNull($column)->where('locale', config('app.locale'))->orderBy($column)->limit($limit)->get();

        foreach ($rows as $row) {
            if ($model::query()->whereKey($row->{$column})->exists()) {
                $links[] = ['label' => $row->slug, 'url' => '/'.$row->slug.'/'];
            }
        }

        return $links;
    }

    /**
     * @return list<string>
     */
    private function templates(string $folder, ?\Closure $keep = null): array
    {
        $names = [];

        foreach ((new Finder)->files()->in(resource_path('views/'.$folder))->depth(0)->name('*.blade.php') as $file) {
            $name = $file->getBasename('.blade.php');

            if (! $keep instanceof \Closure || $keep($name)) {
                $names[] = $name;
            }
        }

        sort($names);

        return $names;
    }
}
