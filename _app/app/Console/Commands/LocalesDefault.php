<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Localization\ChangeDefaultLocale;
use App\Models\Locale;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * The only way to move the default language. It is an operator step, not a panel button: the default language is served without a
 * language prefix, so changing it moves every store address and needs the route cache rebuilt (AGENTS.md rules 4 and 5, ADR 0007).
 */
#[Signature('locales:default {code : Code of an active language} {--force : Do not ask for confirmation}')]
#[Description('Move the default (prefix-less) store language to another active language')]
final class LocalesDefault extends Command
{
    public function handle(ChangeDefaultLocale $change): int
    {
        $code = (string) $this->argument('code');
        $locale = Locale::query()->where('code', $code)->first();

        if (! $locale instanceof Locale) {
            $this->components->error("There is no language with the code {$code}.");

            return self::FAILURE;
        }

        if ($locale->is_default) {
            $this->components->info("{$code} is already the default language.");

            return self::SUCCESS;
        }

        if ($this->option('force') !== true && ! $this->confirm("Every store address changes when {$code} becomes the default. Continue?")) {
            return self::FAILURE;
        }

        try {
            $change->handle($locale);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("{$code} is now the default language.");
        $this->components->warn('The route table was rebuilt with the language change; review redirects before serving visitors.');

        return self::SUCCESS;
    }
}
