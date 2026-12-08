<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;

/**
 * What the member's review page shows about one member: lines still waiting for a review and the member's own product
 * questions. Every query is bound to the member's id.
 */
final readonly class CustomerReviewData
{
    public function __construct(private ShopClock $clock) {}

    private const int LIMIT = 100;

    /**
     * @return array<int, array{id: string, product: string, order_number: string}> order item id => line
     */
    public function pendingLines(int $userId): array
    {
        $rows = RefundedLines::except(DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('o.user_id', $userId)->whereIn('o.status', OrderStatus::receivedValues())->whereNotNull('i.product_id'))
            ->whereNotExists(static fn ($query) => $query->select(DB::raw(1))->from('reviews')->whereColumn('reviews.order_item_id', 'i.id'))
            ->orderByDesc('i.id')->limit(self::LIMIT)->get(['i.id', 'i.product_title_snapshot', 'o.order_number']);
        $lines = [];

        foreach ($rows as $row) {
            $lines[(int) $row->id] = ['id' => (string) $row->id, 'product' => (string) $row->product_title_snapshot, 'order_number' => (string) $row->order_number];
        }

        return $lines;
    }

    /**
     * @return array<string, array{product: string, question: string, answer: string|null, status: string, date: string}> question public id => row
     */
    public function questions(int $userId, string $locale): array
    {
        $rows = DB::table('product_questions as q')
            ->leftJoin('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'q.product_id')->where('t.locale', $locale))
            ->where('q.user_id', $userId)->orderByDesc('q.id')->limit(self::LIMIT)
            ->get(['q.public_id', 'q.question', 'q.answer', 'q.status', 'q.created_at', 't.name']);
        $questions = [];

        foreach ($rows as $row) {
            $status = (string) $row->status;
            // An answer that is not published yet (or was rejected) is not the member's to read.
            $questions[(string) $row->public_id] = [
                'product' => (string) ($row->name ?? '—'), 'question' => (string) $row->question, 'answer' => $status === 'published' && is_string($row->answer) ? $row->answer : null,
                'status' => $status, 'date' => $this->clock->longDate((string) $row->created_at, $locale),
            ];
        }

        return $questions;
    }
}
