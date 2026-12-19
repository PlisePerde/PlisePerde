<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Documents\Catalog\CatalogPdf;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('catalog:pdf')]
#[Description('Draw the PDF catalogues whose fabrics, photos or texts changed (spec 112)')]
final class CatalogPdfs extends Command
{
    public function handle(CatalogPdf $catalogues): int
    {
        $written = $catalogues->refresh();
        $this->components->info($written === [] ? 'Every catalogue is current.' : 'Drew '.count($written).' catalogue(s).');

        return self::SUCCESS;
    }
}
