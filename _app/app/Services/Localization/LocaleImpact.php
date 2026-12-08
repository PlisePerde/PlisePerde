<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Settings\DocumentSettings;
use App\Settings\SeoSettings;
use Illuminate\Support\Facades\DB;

/**
 * What closing a language takes with it: published texts, the people and orders that use it and the settings that name it
 * (DE-02). Read only.
 */
final readonly class LocaleImpact
{
    public function __construct(private SeoSettings $seo, private DocumentSettings $documents) {}

    /**
     * @return array{products: int, pages: int, customers: int, orders: int, linked: list<string>}
     */
    public function of(string $code): array
    {
        $linked = array_keys(array_filter([
            'x_default' => $this->seo->x_default_locale === $code,
            'indexable' => in_array($code, $this->seo->indexable_locales, true),
            'documents' => $this->documents->internal_locale === $code,
        ]));

        return [
            'products' => DB::table('product_translations as t')->join('products as p', 'p.id', '=', 't.product_id')->where('t.locale', $code)->where('p.status', 'published')->count(),
            'pages' => DB::table('page_translations as t')->join('pages as p', 'p.id', '=', 't.page_id')->where('t.locale', $code)->where('t.is_ready', true)->where('p.status', 'published')->count(),
            'customers' => DB::table('users')->where('preferred_locale', $code)->count(),
            'orders' => DB::table('orders')->where('locale', $code)->count(),
            'linked' => $linked,
        ];
    }

    public function sentence(string $code): string
    {
        $impact = $this->of($code);
        $lines = [(string) __('order_ops.locale_impact.counts', ['products' => $impact['products'], 'pages' => $impact['pages'], 'customers' => $impact['customers'], 'orders' => $impact['orders']])];

        foreach ($impact['linked'] as $setting) {
            $lines[] = (string) __('order_ops.locale_impact.linked.'.$setting);
        }

        return implode(' ', $lines);
    }
}
