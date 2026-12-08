<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\RichResultsSamples;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:rich-results-samples')]
#[Description('List one address per sitemap type with its expected schema types and the Rich Results Test and validator links for the hand check')]
final class SeoRichResultsSamples extends Command
{
    public function handle(RichResultsSamples $samples): int
    {
        $rows = $samples->rows();

        if ($rows === []) {
            $this->components->warn('The sitemap has no address to check yet.');

            return self::SUCCESS;
        }

        foreach ($rows as $row) {
            $this->components->twoColumnDetail($row['type'], $row['url']);
            $this->line('  expects: '.implode(', ', $row['expected']));
            $this->line('  rich results test: '.$row['test_link']);
            $this->line('  schema.org validator: '.$row['validator_link']);
        }

        return self::SUCCESS;
    }
}
