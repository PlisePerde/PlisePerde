<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\MeasurableContentAudit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:measurable-content {--locale= : Check one language only} {--json : Print machine readable findings}')]
#[Description('Fail when a published product, category or guide text holds too few measurable facts (AI-27)')]
final class SeoMeasurableContent extends Command
{
    public function handle(MeasurableContentAudit $audit): int
    {
        $only = $this->option('locale');
        $findings = $audit->findings(is_string($only) && $only !== '' ? $only : null);

        if ($this->option('json') === true) {
            $this->line(json_encode(['ok' => $findings === [], 'findings' => $findings], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

            return $findings === [] ? self::SUCCESS : self::FAILURE;
        }

        foreach ($findings as $finding) {
            $this->components->warn($finding['type'].' #'.$finding['id'].' ['.$finding['locale'].'] '.$finding['name'].': '.$finding['facts'].' measurable facts');
        }

        if ($findings === []) {
            $this->components->info('Every published text holds measurable facts.');

            return self::SUCCESS;
        }

        $this->components->error(count($findings).' texts need a measurable fact (size limit, production time, fabric weight).');

        return self::FAILURE;
    }
}
