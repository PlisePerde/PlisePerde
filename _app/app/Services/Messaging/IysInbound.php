<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Data\Messaging\IysChange;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Takes over the changes a recipient made at the İYS (IYS-13). A refusal always wins (IYS-14): an İYS withdrawal is written
 * here at once and cancels any grant still waiting to leave; an İYS "granted" is not allowed to undo a local withdrawal, which
 * is sent to the İYS again instead. Every change carries the İYS reference, so pulling the same page twice changes nothing.
 */
final readonly class IysInbound
{
    private const string CURSOR_KEY = 'iys:inbound-cursor';

    public function __construct(private IysProviders $providers, private ConsentTexts $texts, private PendingCommercialCanceller $canceller) {}

    /**
     * @return array{applied: int, ignored: int}
     */
    public function pull(): array
    {
        $result = ['applied' => 0, 'ignored' => 0];
        $provider = $this->providers->active();

        if (! $provider instanceof IysProvider) {
            return $result;
        }

        try {
            $page = $provider->changes(Cache::get(self::CURSOR_KEY));
        } catch (Throwable $exception) {
            report($exception);

            return $result;
        }

        $failed = false;

        foreach ($page->changes as $change) {
            try {
                $this->apply($change) ? $result['applied']++ : $result['ignored']++;
            } catch (Throwable $exception) {
                report($exception);
                $result['ignored']++;
                $failed = true;
            }
        }

        // A change that failed stays ahead of the cursor, so the next pull takes it again (every change carries its own reference).
        if ($page->nextCursor !== null && ! $failed) {
            Cache::forever(self::CURSOR_KEY, $page->nextCursor);
        }

        return $result;
    }

    private function apply(IysChange $change): bool
    {
        if (DB::table('consents')->where('iys_reference', $change->reference)->exists()) {
            if ($change->action === 'withdrawn') {
                // The withdrawal is written but the cancelling after it may not have finished: it is safe to run again (IYS-19).
                $this->canceller->cancel($change->recipientKey, $change->channel);
            }

            return false;
        }

        $latest = DB::table('consents')->where('recipient_key', $change->recipientKey)->where('channel', $change->channel)->where('purpose', 'marketing')
            ->orderByDesc('occurred_at')->orderByDesc('id')->first();

        if ($change->action === 'granted' && $latest !== null && $latest->action === 'withdrawn') {
            // The refusal wins: tell the İYS again instead of taking the grant.
            DB::table('iys_sync_jobs')->where('consent_id', $latest->id)->where('direction', 'outbound')->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => now(), 'completed_at' => null, 'updated_at' => now()]);
            DB::table('consents')->where('id', $latest->id)->update(['iys_sync_status' => 'pending']);

            return false;
        }

        if ($latest !== null && $latest->action === $change->action) {
            DB::table('consents')->where('id', $latest->id)->update(['iys_sync_status' => 'synced', 'iys_synced_at' => now(), 'iys_reference' => $change->reference]);

            return false;
        }

        $versionId = $latest === null ? $this->texts->current((string) DB::table('locales')->where('is_default', true)->value('code')) : (int) $latest->legal_document_version_id;

        if ($versionId === null) {
            return false;
        }

        DB::transaction(function () use ($change, $versionId, $latest): void {
            $id = DB::table('consents')->insertGetId([
                'user_id' => $latest->user_id ?? null, 'recipient_key' => $change->recipientKey, 'channel' => $change->channel, 'purpose' => 'marketing', 'action' => $change->action,
                'legal_document_version_id' => $versionId, 'source' => config()->string('iys.inbound_source'), 'iys_sync_status' => 'synced',
                'iys_synced_at' => now(), 'iys_reference' => $change->reference, 'occurred_at' => $change->occurredAt,
            ]);
            DB::table('iys_sync_jobs')->insert(['consent_id' => $id, 'direction' => 'inbound', 'status' => 'done', 'next_attempt_at' => now(), 'completed_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

            if ($change->action === 'withdrawn') {
                app(ConsentLedger::class)->block($change->recipientKey, $change->channel);
                $this->cancelWaitingGrants($change);
            }
        });

        if ($change->action === 'withdrawn') {
            // The refusal takes effect at once: whatever commercial message still waits for this recipient ends (IYS-19).
            $this->canceller->cancel($change->recipientKey, $change->channel);
        }

        return true;
    }

    private function cancelWaitingGrants(IysChange $change): void
    {
        $waiting = DB::table('iys_sync_jobs as j')->join('consents as c', 'c.id', '=', 'j.consent_id')
            ->where('j.direction', 'outbound')->where('j.status', 'pending')->where('c.action', 'granted')
            ->where('c.recipient_key', $change->recipientKey)->where('c.channel', $change->channel)->pluck('j.id');

        DB::table('iys_sync_jobs')->whereIn('id', $waiting)->update(['status' => 'cancelled', 'updated_at' => now()]);
    }
}
