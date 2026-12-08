<?php

declare(strict_types=1);

namespace App\Services\Reviews;

use App\Models\Slug;
use App\Services\Audit\AuditLogger;
use App\Services\Routing\ContentUrl;
use Illuminate\Support\Facades\DB;

/**
 * The customer photo gallery (A-07): photos of approved reviews whose writer allowed it. The permission is a separate,
 * unticked box; the writer's own review stays whatever happens to the permission, and staff can take a review out of the
 * gallery at any time.
 */
final readonly class CustomerPhotos
{
    public function __construct(private ContentUrl $urls, private AuditLogger $audit) {}

    public function allow(string $reviewPublicId): void
    {
        DB::table('reviews')->where('public_id', $reviewPublicId)->whereNull('gallery_consent_at')->update(['gallery_consent_at' => now()]);
    }

    public function withdraw(string $reviewPublicId, int $actorId): void
    {
        DB::table('reviews')->where('public_id', $reviewPublicId)->update(['gallery_consent_at' => null]);
        $this->audit->record('review', 'gallery_removed', 'Review taken out of the photo gallery', ['review' => $reviewPublicId, 'by' => $actorId]);
    }

    /**
     * @return list<array{src: string, product: string, url: string|null}> newest permission first
     */
    public function latest(int $limit, string $locale): array
    {
        $rows = DB::table('review_photos as p')->join('reviews as r', 'r.id', '=', 'p.review_id')
            ->leftJoin('product_translations as t', static fn ($join) => $join->on('t.product_id', '=', 'r.product_id')->where('t.locale', $locale))
            ->where('r.status', 'approved')->whereNotNull('r.gallery_consent_at')
            ->orderByDesc('r.gallery_consent_at')->orderBy('p.position')->limit($limit)->get(['p.public_id', 'r.product_id', 't.name']);
        $slugs = Slug::query()->whereIn('product_id', $rows->pluck('product_id')->unique()->all())->where('locale', $locale)->pluck('slug', 'product_id');

        return array_values($rows->map(function (object $row) use ($slugs, $locale): array {
            $slug = $slugs->get($row->product_id);

            return ['src' => route('review.photo', ['publicId' => $row->public_id], false), 'product' => (string) $row->name, 'url' => is_string($slug) ? $this->urls->path($slug, $locale) : null];
        })->all());
    }
}
