<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * The generated texts that wait for a person to approve them (BM-04): they sit in the translation tabs of products and
 * categories, so without this list nobody sees how many there are.
 */
final readonly class PendingDrafts
{
    private const int LIMIT = 100;

    private const array SOURCES = [
        'product' => ['product_translations', 'product_id', Product::class],
        'category' => ['category_translations', 'category_id', Category::class],
    ];

    /**
     * @return list<array{key: string, type: string, model: class-string<Model>, id: int, name: string, locale: string, drafted_at: string|null}> the oldest first
     */
    public function all(): array
    {
        $drafts = [];

        foreach (self::SOURCES as $type => [$table, $column, $model]) {
            foreach (DB::table($table)->whereNotNull('description_draft')->where('description_draft', '!=', '')->orderBy('ai_drafted_at')->limit(self::LIMIT)->get([$column, 'name', 'locale', 'ai_drafted_at']) as $row) {
                $drafts[] = ['key' => $type.'-'.$row->{$column}.'-'.$row->locale, 'type' => $type, 'model' => $model, 'id' => (int) $row->{$column}, 'name' => (string) $row->name, 'locale' => (string) $row->locale, 'drafted_at' => $row->ai_drafted_at === null ? null : (string) $row->ai_drafted_at];
            }
        }

        usort($drafts, static fn (array $one, array $other): int => [$one['drafted_at'] ?? '', $one['key']] <=> [$other['drafted_at'] ?? '', $other['key']]);

        return $drafts;
    }
}
