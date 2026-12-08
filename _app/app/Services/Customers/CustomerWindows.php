<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\OrderStatus;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Localization\SizeFormatter;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * "My windows" (K-10): every size the member has ordered, once per product, room and size, with the product page that opens
 * at that size. It reads the member's own orders only and stores nothing of its own.
 */
final readonly class CustomerWindows
{
    private const int LIMIT = 100;

    public function __construct(private ContentUrl $urls, private Locales $locales, private SizeFormatter $sizes) {}

    /**
     * @return list<array{id: string, room: string, product: string, size: string, url: string|null}> newest first
     */
    public function of(int $userId, string $locale): array
    {
        $lines = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('o.user_id', $userId)
            ->whereNotIn('o.status', [OrderStatus::PendingPayment->value, OrderStatus::Cancelled->value])
            ->whereNotNull('i.width_mm')->orderByDesc('i.id')->limit(self::LIMIT * 3)
            ->get(['i.id', 'i.product_id', 'i.product_title_snapshot', 'i.room_label', 'i.width_mm', 'i.height_mm']);
        $slugs = Slug::query()->whereIn('product_id', $lines->pluck('product_id')->unique()->all())->where('locale', $locale)->pluck('slug', 'product_id');
        $names = config()->array('wizard.query');
        $query = $names[$locale] ?? $names[$this->locales->default()->code];
        $windows = [];

        foreach ($lines as $line) {
            $key = implode('|', [$line->product_id, $line->room_label, $line->width_mm, $line->height_mm]);
            $windows[$key] ??= $this->row($line, $slugs->get($line->product_id), $query, $locale);
        }

        return array_slice(array_values($windows), 0, self::LIMIT);
    }

    /**
     * @param  array<string, string>  $query
     * @return array{id: string, room: string, product: string, size: string, url: string|null}
     */
    private function row(stdClass $line, mixed $slug, array $query, string $locale): array
    {
        return [
            'id' => 'window-'.$line->id,
            'room' => (string) ($line->room_label ?? ''),
            'product' => (string) $line->product_title_snapshot,
            'size' => $this->sizes->centimetreSize((int) $line->width_mm, (int) $line->height_mm, $locale),
            'url' => is_string($slug) ? $this->urls->path($slug, $locale).'?'.http_build_query([$query['width'] => $line->width_mm, $query['height'] => $line->height_mm]) : null,
        ];
    }
}
