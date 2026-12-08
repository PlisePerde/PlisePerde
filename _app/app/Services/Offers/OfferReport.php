<?php

declare(strict_types=1);

namespace App\Services\Offers;

use App\Data\Offers\OfferFigures;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The offer funnel over a period (campaigns.md, teklif raporu): shows, additions, orders, the conversion from show to order and
 * the extra revenue of the lines an offer brought, kept per currency (KMP-56: currencies are never added together).
 */
final readonly class OfferReport
{
    /**
     * @return array<int, OfferFigures> offer id => figures of the days from..until (inclusive, shop days)
     */
    public function figures(string $from, string $until): array
    {
        $rows = DB::table('offer_daily_stats')->whereBetween('stat_date', [$from, $until])
            ->groupBy('offer_id', 'currency_code')->orderBy('offer_id')->orderBy('currency_code')
            ->selectRaw('offer_id, currency_code, SUM(impressions) as impressions, SUM(add_to_carts) as add_to_carts, SUM(orders) as orders, SUM(revenue_minor) as revenue_minor')
            ->get();

        $figures = [];

        foreach ($rows as $row) {
            $id = (int) $row->offer_id;
            $figures[$id] = ($figures[$id] ?? new OfferFigures)->plus($this->one($row));
        }

        return $figures;
    }

    /**
     * The offers shown at least once in the range, one row each, the most shown first (campaign report, PNL-01-0533).
     *
     * @return list<array{offer_id: int, title: string, kind: string, figures: OfferFigures}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $figures = array_filter($this->figures($from->toDateString(), $to->toDateString()), static fn (OfferFigures $one): bool => $one->impressions > 0 || $one->addToCarts > 0 || $one->orders > 0);

        if ($figures === []) {
            return [];
        }

        $offers = DB::table('offers')->whereIn('id', array_keys($figures))->select(['id', 'kind'])
            ->selectSub(DB::table('offer_translations')->select('title')->whereColumn('offer_translations.offer_id', 'offers.id')->orderBy('id')->limit(1), 'first_title')
            ->get()->keyBy('id');
        $rows = [];

        foreach ($figures as $id => $one) {
            $offer = $offers->get($id);
            $rows[] = ['offer_id' => $id, 'title' => (string) ($offer->first_title ?? ''), 'kind' => (string) ($offer->kind ?? ''), 'figures' => $one];
        }

        usort($rows, static fn (array $a, array $b): int => [$b['figures']->impressions, $a['offer_id']] <=> [$a['figures']->impressions, $b['offer_id']]);

        return $rows;
    }

    /**
     * @param  array<int, OfferFigures>  $figures
     */
    public function total(array $figures): OfferFigures
    {
        return array_reduce($figures, static fn (OfferFigures $sum, OfferFigures $one): OfferFigures => $sum->plus($one), new OfferFigures);
    }

    private function one(stdClass $row): OfferFigures
    {
        $revenue = (int) $row->revenue_minor;

        return new OfferFigures((int) $row->impressions, (int) $row->add_to_carts, (int) $row->orders, $revenue === 0 ? [] : [(string) $row->currency_code => $revenue]);
    }
}
