<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Enums\AiContentType;
use App\Models\LegalDocument;
use App\Models\Media;
use Illuminate\Support\Facades\DB;

/**
 * Searchable target lists of the AI content screen: id => visible name, for the record kinds a text can be written to.
 */
final class AiTargetOptions
{
    private const int LIMIT = 30;

    /**
     * @return array<int, string>
     */
    public function search(AiContentType $type, string $query): array
    {
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($query)).'%';

        return match ($type) {
            AiContentType::ProductDescription => $this->fromTranslations('product_translations', 'product_id', $like),
            AiContentType::CategoryText => $this->fromTranslations('category_translations', 'category_id', $like),
            AiContentType::LegalDraft => LegalDocument::query()->where('code_key', 'like', $like)->orderBy('code_key')->limit(self::LIMIT)->pluck('code_key', 'id')->all(),
            AiContentType::AltText => Media::query()->notTrashed()->where('file_name', 'like', $like)->orderBy('file_name')->limit(self::LIMIT)->pluck('file_name', 'id')->all(),
            default => [],
        };
    }

    public function label(AiContentType $type, int|string|null $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        return $this->single($type, (int) $id) ?? $this->search($type, '')[(int) $id] ?? null;
    }

    private function single(AiContentType $type, int $id): ?string
    {
        return match ($type) {
            AiContentType::ProductDescription => DB::table('product_translations')->where('product_id', $id)->value('name'),
            AiContentType::CategoryText => DB::table('category_translations')->where('category_id', $id)->value('name'),
            AiContentType::LegalDraft => LegalDocument::query()->whereKey($id)->value('code_key'),
            AiContentType::AltText => Media::query()->whereKey($id)->value('file_name'),
            default => null,
        };
    }

    /**
     * @return array<int, string>
     */
    private function fromTranslations(string $table, string $foreignKey, string $like): array
    {
        return DB::table($table)->where('name', 'like', $like)->orderBy('name')->limit(self::LIMIT)->pluck('name', $foreignKey)->all();
    }
}
