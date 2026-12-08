<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\LegalDocuments\LegalDocumentResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Products\ProductResource;
use App\Jobs\BuildSeoReport;
use App\Models\Category;
use App\Models\LegalDocument;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Seo\SeoAudit;
use App\Services\Seo\SeoReportSnapshot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The findings of the SEO audit as report rows: ordered by problem, each with the address of the screen that fixes it. The
 * records the findings point at are read with one query per kind, whatever the number of findings.
 */
final readonly class SeoFindingRows
{
    /** The address of a row whose record has no screen the signed-in staff member may open. */
    public const string NO_URL = '#';

    public function __construct(private SeoReportSnapshot $snapshot) {}

    /**
     * The rows of the last audit; while there is none the audit is queued and the list is empty (SEO-02-0130).
     *
     * @param  string|null  $locale  limits the rows to one language
     * @return list<array{key: string, problem: string, locale: string, type: string, name: string, url: string}>
     */
    public function rows(?string $locale): array
    {
        $findings = $this->snapshot->findings($locale);

        if ($findings === null) {
            BuildSeoReport::dispatch();
            $findings = $this->snapshot->findings($locale) ?? [];
        }

        $records = $this->recordsOf($findings);
        $rows = [];

        foreach (SeoAudit::bySeverity() as $problem) {
            foreach ($findings as $finding) {
                if ($finding['problem'] === $problem) {
                    $rows[] = [
                        'key' => implode('|', [$problem, $finding['locale'], $finding['type'], $finding['id']]),
                        'problem' => $problem, 'locale' => $finding['locale'], 'type' => $finding['type'], 'name' => $finding['name'],
                        'url' => $this->editUrl($records[$finding['type']][$finding['id']] ?? null),
                    ];
                }
            }
        }

        return $rows;
    }

    /**
     * @param  list<array{type: string, id: int}>  $findings
     * @return array<string, Collection<int, Model>> kind => records by id
     */
    private function recordsOf(array $findings): array
    {
        $ids = [];

        foreach ($findings as $finding) {
            $ids[$finding['type']][] = $finding['id'];
        }

        $models = ['product' => Product::class, 'category' => Category::class, 'page' => Page::class, 'post' => Post::class, 'legal' => LegalDocument::class];
        $records = [];

        foreach ($models as $type => $model) {
            $query = $model::query()->whereKey(array_unique($ids[$type] ?? []));
            // Their panel addresses carry the slug (ADM-03), so the slugs come with the same read.
            $records[$type] = isset($ids[$type]) ? ($model === LegalDocument::class ? $query : $query->with('panelSlugs'))->get()->keyBy('id') : collect();
        }

        return $records;
    }

    private function editUrl(?Model $record): string
    {
        return match (true) {
            $record instanceof Product => ProductResource::getUrl('edit', ['record' => $record]),
            $record instanceof Category => CategoryResource::getUrl('edit', ['record' => $record]),
            $record instanceof Page => PageResource::getUrl('edit', ['record' => $record]),
            $record instanceof Post => PostResource::getUrl('edit', ['record' => $record]),
            $record instanceof LegalDocument && LegalDocumentResource::canAccess() => LegalDocumentResource::getUrl('view', ['record' => $record]),
            default => self::NO_URL,
        };
    }
}
