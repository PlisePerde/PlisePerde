<?php

declare(strict_types=1);

namespace App\Services\Merchant;

use App\Contracts\MerchantFeedDriver;
use App\Data\Merchant\FeedDefinition;
use App\Data\Merchant\FeedResult;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Stage 1: a tab-separated file per country. It is written under a temporary name and renamed when complete, so a request
 * during generation still gets the previous whole file (GMC-17).
 */
final readonly class FileFeedDriver implements MerchantFeedDriver
{
    public function publish(FeedDefinition $feed, FeedResult $result): void
    {
        $disk = Storage::disk('local');
        $path = $this->path($feed->key);
        $temporary = $path.'.'.bin2hex(random_bytes(6)).'.tmp';

        $disk->put($temporary, $this->tsv($result->rows));
        $disk->move($temporary, $path);
    }

    public function path(string $key): string
    {
        return trim(config()->string('merchant.directory'), '/').'/google-products-'.$key.'.tsv';
    }

    public function contents(string $key): ?string
    {
        $disk = Storage::disk('local');

        return $disk->exists($this->path($key)) ? $disk->get($this->path($key)) : null;
    }

    public function modifiedAt(string $key): ?CarbonImmutable
    {
        $disk = Storage::disk('local');

        return $disk->exists($this->path($key)) ? CarbonImmutable::createFromTimestampUTC($disk->lastModified($this->path($key))) : null;
    }

    /**
     * @param  list<array<string, string>>  $rows
     */
    private function tsv(array $rows): string
    {
        /** @var list<string> $columns */
        $columns = config('merchant.columns');
        $lines = [implode("\t", $columns)];

        foreach ($rows as $row) {
            $lines[] = implode("\t", array_map(static fn (string $column): string => preg_replace('/[\t\r\n]+/u', ' ', $row[$column] ?? '') ?? '', $columns));
        }

        return implode("\n", $lines)."\n";
    }
}
