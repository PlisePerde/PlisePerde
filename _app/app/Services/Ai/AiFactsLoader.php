<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\Ai\AiFacts;
use App\Enums\AiContentType;
use App\Exceptions\Ai\AiContentException;
use App\Models\Category;
use App\Models\LegalDocument;
use App\Models\Media;
use App\Models\Product;

/**
 * Reads the catalog facts of the record a text is written for. Only product, category, legal document and file data is read;
 * no customer, order or address table is touched (AI-32).
 */
final class AiFactsLoader
{
    /**
     * @throws AiContentException when the target record does not exist
     */
    public function load(AiContentType $type, ?int $targetId, string $locale): ?AiFacts
    {
        if (! $type->needsTarget()) {
            return null;
        }

        if ($targetId === null) {
            throw AiContentException::targetMissing();
        }

        return match ($type) {
            AiContentType::ProductDescription => $this->product($targetId, $locale),
            AiContentType::CategoryText => $this->category($targetId, $locale),
            AiContentType::LegalDraft => $this->legalDocument($targetId),
            AiContentType::AltText => $this->media($targetId),
            default => null,
        };
    }

    private function product(int $id, string $locale): AiFacts
    {
        $product = Product::query()->with('translations')->find($id) ?? throw AiContentException::targetMissing();
        $name = (string) ($product->translated('name', $locale) ?? $product->translations->pluck('name')->first() ?? $product->public_id);
        $limits = ['min_width' => $product->measure('min_width_mm'), 'max_width' => $product->measure('max_width_mm'), 'min_height' => $product->measure('min_height_mm'), 'max_height' => $product->measure('max_height_mm')];
        $lines = ['name: '.$name];

        foreach ($limits as $key => $value) {
            if ($value !== null) {
                $lines[] = str_replace('_', ' ', $key).' (mm): '.$value;
            }
        }

        return new AiFacts($name, $lines, $limits);
    }

    private function category(int $id, string $locale): AiFacts
    {
        $category = Category::query()->with('translations')->find($id) ?? throw AiContentException::targetMissing();
        $name = (string) ($category->translated('name', $locale) ?? $category->translations->pluck('name')->first() ?? $category->getKey());

        return new AiFacts($name, ['name: '.$name]);
    }

    private function legalDocument(int $id): AiFacts
    {
        $document = LegalDocument::query()->find($id) ?? throw AiContentException::targetMissing();

        return new AiFacts((string) $document->code_key, ['document: '.$document->code_key]);
    }

    private function media(int $id): AiFacts
    {
        $media = Media::query()->find($id) ?? throw AiContentException::targetMissing();

        return new AiFacts((string) $media->file_name, ['file: '.$media->file_name]);
    }
}
