<?php

declare(strict_types=1);

namespace App\Services\Privacy\Retention\Steps;

use App\Services\Privacy\Retention\RetentionStep;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Technical sign-in records ended on schedule (data-retention.md §2): one-time codes after `ops.prune.otp_codes_days`, and
 * sessions that stayed idle for the session lifetime plus `ops.prune.sessions_grace_days`.
 */
final class ExpiredCredentialStep implements RetentionStep
{
    public function key(): string
    {
        return 'sign_in_records';
    }

    public function needsConfirmation(): bool
    {
        return false;
    }

    public function periodIsSet(): bool
    {
        return true;
    }

    public function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(config()->integer('ops.prune.otp_codes_days'));
    }

    public function countDue(): int
    {
        return DB::table('otp_codes')->where('created_at', '<', $this->cutoff())->count()
            + DB::table('sessions')->where('last_activity', '<', $this->sessionCutoff())->count();
    }

    public function end(): int
    {
        $ended = 0;

        do {
            $ids = DB::table('otp_codes')->where('created_at', '<', $this->cutoff())->orderBy('id')->limit(config()->integer('ops.prune.batch_size'))->pluck('id')->all();
            $ended += $ids === [] ? 0 : DB::table('otp_codes')->whereIn('id', $ids)->delete();
        } while ($ids !== []);

        return $ended + DB::table('sessions')->where('last_activity', '<', $this->sessionCutoff())->delete();
    }

    private function sessionCutoff(): int
    {
        return now()->subMinutes(config()->integer('session.lifetime'))->subDays(config()->integer('ops.prune.sessions_grace_days'))->getTimestamp();
    }
}
