<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

/**
 * `/humans.txt` (sitemap-robots.md SR-31): the developer credit from settings and the last deploy date; no staff names or personal e-mail.
 */
final readonly class HumansTxtController
{
    public function __invoke(GeneralSettings $general): Response
    {
        $lines = ['/* DEVELOPER */', 'Name: '.$general->developer_name, 'Site: '.$general->developer_url];

        $deployedAt = $this->deployedAt();

        if ($deployedAt instanceof CarbonImmutable) {
            $lines = [...$lines, '', '/* SITE */', 'Last update: '.$deployedAt->format('Y/m/d')];
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** The front-end build manifest is rewritten on every deploy, so its modification time is the deploy date. */
    private function deployedAt(): ?CarbonImmutable
    {
        $manifest = public_path('build/manifest.json');
        $modifiedAt = is_file($manifest) ? filemtime($manifest) : false;

        return $modifiedAt === false ? null : CarbonImmutable::createFromTimestampUTC($modifiedAt);
    }
}
