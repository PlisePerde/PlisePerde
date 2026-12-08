<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\ErasureReplay;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('privacy:replay-erasures {--export= : Write the ledger of erased accounts to this file and change nothing} {--ledger= : Ledger file written before the restore}')]
#[Description('Apply completed account erasures again after a database restore (RET-10)')]
final class PrivacyReplayErasures extends Command
{
    public function handle(ErasureReplay $replay): int
    {
        $export = $this->option('export');

        if (is_string($export) && $export !== '') {
            $ids = $replay->ledger();
            File::put($export, implode(PHP_EOL, $ids).PHP_EOL);
            $this->components->info('Wrote '.count($ids).' account id(s).');

            return self::SUCCESS;
        }

        $ledger = $this->option('ledger');
        $ids = [];

        if (is_string($ledger) && $ledger !== '') {
            if (! File::isFile($ledger)) {
                $this->components->error('The ledger file does not exist.');

                return self::FAILURE;
            }

            $ids = array_values(array_filter(array_map(trim(...), File::lines($ledger)->all())));
        }

        $result = $replay->replay($ids);
        $this->components->info('Erased '.count($result['erased']).' account(s) again.');

        foreach ($result['blocked'] as $publicId) {
            $this->components->error('Account '.$publicId.' could not be erased (open order, return or service request, or last super admin).');
        }

        return $result['blocked'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
