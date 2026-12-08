<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\ValueObjects\Money;

/**
 * One page of a bulk price preview as staff read it: what is priced, old and new, and the difference, the biggest change
 * first. Names are read only for the rows on the page (docs/06-panels/blueprints/admin-bulk-price.md, AE-04).
 *
 * @phpstan-type PreviewRow array{type: string, id: int, product_id: int|null, old: int, new: int, valid: bool}
 */
final readonly class BulkPricePreviewRows
{
    public function __construct(private BulkPriceTargetLabels $labels, private MoneyFormatter $money, private BaseCurrency $currency) {}

    public static function pages(int $rows): int
    {
        return max(1, (int) ceil($rows / config()->integer('panel_limits.bulk_price.preview_page')));
    }

    /**
     * @param  list<PreviewRow>  $preview
     * @return list<array{target: string, old: string, new: string, difference: string, valid: bool}>
     */
    public function page(array $preview, int $page): array
    {
        usort($preview, static fn (array $one, array $other): int => [$other['valid'] ? 0 : 1, abs($other['new'] - $other['old'])] <=> [$one['valid'] ? 0 : 1, abs($one['new'] - $one['old'])]);
        $size = config()->integer('panel_limits.bulk_price.preview_page');
        $slice = array_slice($preview, (min(max(1, $page), self::pages(count($preview))) - 1) * $size, $size);

        return $this->describe($slice);
    }

    /**
     * @param  list<PreviewRow>  $rows
     * @return list<array{target: string, old: string, new: string, difference: string, valid: bool}>
     */
    public function describe(array $rows): array
    {
        $names = $this->labels->for($rows);

        return array_map(fn (string $name, array $row): array => [
            'target' => $name,
            'old' => $this->amount($row['old']),
            'new' => $this->amount($row['new']),
            'difference' => ($row['new'] > $row['old'] ? '+' : '').$this->amount($row['new'] - $row['old']).($row['old'] > 0 ? ' ('.($row['new'] > $row['old'] ? '+' : ($row['new'] < $row['old'] ? '−' : '')).$this->money->percent(intdiv(abs($row['new'] - $row['old']) * 10000 + intdiv($row['old'], 2), $row['old']), app()->getLocale()).')' : ''),
            'valid' => $row['valid'],
        ], $names, $rows);
    }

    /**
     * @param  list<PreviewRow>  $preview
     */
    public function summary(array $preview): string
    {
        return (string) __('order_ops.bulk_price.summary', [
            'prices' => count($preview),
            'up' => count(array_filter($preview, static fn (array $row): bool => $row['new'] > $row['old'])),
            'down' => count(array_filter($preview, static fn (array $row): bool => $row['new'] < $row['old'])),
            'invalid' => count(array_filter($preview, static fn (array $row): bool => ! $row['valid'])),
        ]);
    }

    private function amount(int $minor): string
    {
        return $this->money->format(Money::ofMinor($minor, $this->currency->code(), $this->currency->exponent()), app()->getLocale());
    }
}
