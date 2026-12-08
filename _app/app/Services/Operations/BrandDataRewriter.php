<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\Product;
use App\Models\SeoMetadata;
use App\Settings\MessagingSettings;
use App\Settings\SecuritySettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Moves stored brand data to a new brand: a product's own brand, typed SEO titles and the sender name/addresses
 * (brand-migration.md; TD-051, TD-127, TD-130). `plan()` only reads; `apply()` writes through models and settings
 * so observers and caches run. Matching is case-insensitive, replacement uses the new spelling.
 */
final readonly class BrandDataRewriter
{
    private const array SEO_COLUMNS = ['meta_title', 'og_title', 'twitter_title'];

    public function __construct(private MessagingSettings $messaging, private SecuritySettings $security) {}

    /**
     * @return list<BrandRewriteChange>
     */
    public function plan(string $oldBrand, string $newBrand, ?string $oldDomain = null, ?string $newDomain = null): array
    {
        $changes = [];

        foreach ($this->rowsSpelling(Product::query(), 'brand', $oldBrand) as $product) {
            $changes[] = $this->change('products.brand#'.$product->getKey(), (string) $product->getAttribute('brand'), $oldBrand, $newBrand);
        }

        foreach (self::SEO_COLUMNS as $column) {
            foreach ($this->rowsSpelling(SeoMetadata::query(), $column, $oldBrand) as $seo) {
                $changes[] = $this->change('seo_metadata.'.$column.'#'.$seo->getKey(), (string) $seo->getAttribute($column), $oldBrand, $newBrand);
            }
        }

        foreach ($this->settingValues() as $target => $value) {
            $replaced = $this->replaceInsensitive($value, $oldBrand, $newBrand);

            if ($oldDomain !== null && $newDomain !== null && $target !== 'settings.messaging.mail_from_name') {
                $replaced = $this->replaceInsensitive($replaced, '@'.$oldDomain, '@'.$newDomain);
            }

            if ($replaced !== $value) {
                $changes[] = new BrandRewriteChange($target, $value, $replaced);
            }
        }

        return $changes;
    }

    /**
     * @param  list<BrandRewriteChange>  $changes
     */
    public function apply(array $changes): int
    {
        DB::transaction(function () use ($changes): void {
            foreach ($changes as $change) {
                $this->write($change);
            }
        });

        return count($changes);
    }

    private function write(BrandRewriteChange $change): void
    {
        if (preg_match('/^(products|seo_metadata)\.(\w+)#(\d+)$/', $change->target, $parts) === 1) {
            $model = $parts[1] === 'products' ? Product::query()->findOrFail((int) $parts[3]) : SeoMetadata::query()->findOrFail((int) $parts[3]);
            $model->setAttribute($parts[2], $change->to);
            $model->save();

            return;
        }

        match ($change->target) {
            'settings.messaging.mail_from_name' => $this->saveMessaging('mail_from_name', $change->to),
            'settings.messaging.mail_from_address' => $this->saveMessaging('mail_from_address', $change->to),
            'settings.security.security_contact' => $this->saveSecurity($change->to),
            default => throw new \InvalidArgumentException('Unknown brand rewrite target '.$change->target),
        };
    }

    private function saveMessaging(string $property, string $value): void
    {
        $this->messaging->{$property} = $value;
        $this->messaging->save();
    }

    private function saveSecurity(string $value): void
    {
        $this->security->security_contact = $value;
        $this->security->save();
    }

    /**
     * @return array<string, string>
     */
    private function settingValues(): array
    {
        return [
            'settings.messaging.mail_from_name' => $this->messaging->mail_from_name,
            'settings.messaging.mail_from_address' => $this->messaging->mail_from_address,
            'settings.security.security_contact' => $this->security->security_contact,
        ];
    }

    private function change(string $target, string $value, string $old, string $new): BrandRewriteChange
    {
        return new BrandRewriteChange($target, $value, $this->replaceInsensitive($value, $old, $new));
    }

    private function replaceInsensitive(string $value, string $old, string $new): string
    {
        return $old === '' ? $value : (string) preg_replace_callback('/'.preg_quote($old, '/').'/iu', static fn (): string => $new, $value);
    }

    /**
     * Rows whose column spells the term, compared in PHP so the match is the same on SQLite and MySQL collations.
     *
     * @param  Builder<Product>|Builder<SeoMetadata>  $query
     * @return Collection<int, Model>
     */
    private function rowsSpelling(Builder $query, string $column, string $term): Collection
    {
        /** @var list<Model> $rows */
        $rows = $query->whereNotNull($column)->get()->all();

        return collect($rows)
            ->filter(static fn (Model $row): bool => mb_stripos((string) $row->getAttribute($column), $term) !== false)
            ->values();
    }
}
