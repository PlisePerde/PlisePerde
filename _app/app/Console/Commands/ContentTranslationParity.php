<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Localization\TranslationParity;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:translation-parity {--strict : Fail when a translation is shorter than the main language}')]
#[Description('Warn about translations with fewer blocks, links, questions or search fields than the main language')]
final class ContentTranslationParity extends Command
{
    public function handle(TranslationParity $parity): int
    {
        $findings = $parity->findings();

        if ($findings === []) {
            $this->components->info('Every translation carries at least what the main language carries.');

            return self::SUCCESS;
        }

        $this->table(['record', 'locale', 'measure', 'main language', 'translation'], $findings);
        $this->components->warn(count($findings).' places where a translation has less than the main language.');

        return $this->option('strict') === true ? self::FAILURE : self::SUCCESS;
    }
}
