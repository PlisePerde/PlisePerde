<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Localization\LangAuditor;
use App\Services\Localization\LangFinding;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use LogicException;

#[Signature('lang:missing {--locale= : Audit one language only, switched on or not} {--json : Print machine readable findings}')]
#[Description('Fail when an active language lacks keys, files, placeholders, tags or plural forms of the default language')]
final class LangMissing extends Command
{
    public function handle(LangAuditor $auditor): int
    {
        $only = $this->option('locale');

        try {
            $findings = $auditor->findings(is_string($only) && $only !== '' ? $only : null);
        } catch (LogicException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $failed = array_filter($findings, static fn (LangFinding $finding): bool => $finding->fails()) !== [];

        if ($this->option('json') === true) {
            $this->line(json_encode(['ok' => ! $failed, 'findings' => array_map(static fn (LangFinding $finding): array => ['kind' => $finding->kind, 'message' => $finding->message, 'source' => $finding->source], $findings)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

            return $failed ? self::FAILURE : self::SUCCESS;
        }

        foreach ($this->ofKind($findings, LangFinding::ERROR) as $finding) {
            $this->components->error($finding->message.($finding->source === null ? '' : ' (tr: '.$finding->source.')'));
        }

        $extra = $this->ofKind($findings, LangFinding::EXTRA);

        if ($extra !== []) {
            $this->components->error('Surplus keys that the default language does not have:');
            $this->components->bulletList(array_map(static fn (LangFinding $finding): string => $finding->message, $extra));
        }

        foreach ($this->ofKind($findings, LangFinding::WARNING) as $finding) {
            $this->components->warn($finding->message);
        }

        if ($failed) {
            return self::FAILURE;
        }

        $this->components->info('All active languages match the default language.');

        return self::SUCCESS;
    }

    /**
     * @param  list<LangFinding>  $findings
     * @return list<LangFinding>
     */
    private function ofKind(array $findings, string $kind): array
    {
        return array_values(array_filter($findings, static fn (LangFinding $finding): bool => $finding->kind === $kind));
    }
}
