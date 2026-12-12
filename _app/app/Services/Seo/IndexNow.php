<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\SeoMetadata;
use App\Models\User;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\ValueObjects\SeoTarget;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * IndexNow announcements for Bing and Yandex (docs/07-seo-geo/sitemap-robots.md SR-20…SR-25). Changed URLs are queued, then
 * sent in one batch per window. Nothing is queued or sent unless this is production, the setting is on and a key exists.
 * Google is never told this way (SR-25).
 */
final readonly class IndexNow
{
    public function __construct(private SeoSettings $settings, private GeneralSettings $general, private ContentUrl $urls) {}

    public function enabled(): bool
    {
        return app()->isProduction() && $this->settings->indexnow_enabled && $this->key() !== '';
    }

    public function key(): string
    {
        return config()->string('seo.indexnow.key');
    }

    /**
     * @param  iterable<string>  $absoluteUrls
     */
    public function queue(iterable $absoluteUrls): void
    {
        if (! $this->enabled()) {
            return;
        }

        foreach ($absoluteUrls as $url) {
            DB::table('indexnow_urls')->insertOrIgnore(['url' => $url, 'pending_key' => hash('sha256', $url), 'queued_at' => now(), 'next_attempt_at' => now()]);
        }
    }

    /**
     * All language URLs of a product, category, page or post (its slugs), used when it is published, changed, withdrawn,
     * renamed or deleted.
     */
    public function queueModel(Model $target): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->queue($this->urlsOf(SeoTarget::of($target)));
    }

    /**
     * The address of a changed SEO row: the content in the row's language, or the fixed route.
     */
    public function queueSeoTarget(SeoMetadata $row): void
    {
        if (! $this->enabled()) {
            return;
        }

        if (is_string($row->route_key) && str_starts_with($row->route_key, SeoTarget::LEGAL_PREFIX)) {
            $slug = (string) config('legal.pages.'.substr($row->route_key, strlen(SeoTarget::LEGAL_PREFIX)).'.'.$row->locale);

            if ($slug !== '') {
                $this->queue([$this->urls->absolute($slug, $row->locale)]);
            }

            return;
        }

        if ($row->route_key !== null) {
            $this->queue([$row->route_key === SeoTarget::ROUTE_HOME ? $this->urls->absolute('', $row->locale) : rtrim($this->general->site_url, '/').app(StorePages::class)->path('blog', $row->locale)]);

            return;
        }

        foreach (['product_id', 'category_id', 'page_id', 'post_id'] as $column) {
            if ($row->getAttribute($column) !== null) {
                $slug = DB::table('slugs')->where($column, $row->getAttribute($column))->where('locale', $row->locale)->value('slug');

                if (is_string($slug)) {
                    $this->queue([$this->urls->absolute($slug, $row->locale)]);
                }
            }
        }
    }

    /**
     * @return list<string>
     */
    public function urlsOf(SeoTarget $target): array
    {
        return array_values(DB::table('slugs')->where($target->column, $target->value)->get(['slug', 'locale'])
            ->map(fn (object $row): string => $this->urls->absolute((string) $row->slug, (string) $row->locale))->all());
    }

    /**
     * The addresses that were given up on and never announced: the request was refused or the last allowed retry failed. The row
     * stays until the same address is announced again (then it is queued afresh and this one is no longer the newest).
     *
     * @return array<int, array{id: int, url: string, last_status: string|null, attempts: int, queued_at: string}>
     */
    public function failures(): array
    {
        $rows = DB::table('indexnow_urls as failed')->whereNull('failed.sent_at')->whereNull('failed.pending_key')->where('failed.attempts', '>', 0)
            ->whereNotExists(static fn ($later) => $later->from('indexnow_urls as newer')->whereColumn('newer.url', 'failed.url')->whereColumn('newer.id', '>', 'failed.id')->where(static fn ($open) => $open->whereNotNull('newer.sent_at')->orWhereNotNull('newer.pending_key')))
            ->orderByDesc('failed.id')->limit(config()->integer('seo.indexnow.failure_rows'))->get(['failed.id', 'failed.url', 'failed.last_status', 'failed.attempts', 'failed.queued_at']);

        $failures = [];

        foreach ($rows as $row) {
            $failures[(int) $row->id] = ['id' => (int) $row->id, 'url' => (string) $row->url, 'last_status' => $row->last_status === null ? null : (string) $row->last_status, 'attempts' => (int) $row->attempts, 'queued_at' => (string) $row->queued_at];
        }

        return $failures;
    }

    /**
     * Sends one batch of due URLs; returns how many were accepted.
     */
    public function send(): int
    {
        if (! $this->enabled()) {
            return 0;
        }

        $rows = DB::table('indexnow_urls')->whereNull('sent_at')->whereNotNull('pending_key')->where('next_attempt_at', '<=', now())->orderBy('id')->limit(config()->integer('seo.indexnow.max_urls'))->get(['id', 'url', 'attempts']);

        if ($rows->isEmpty()) {
            return 0;
        }

        // Leased before sending: an overlapping run finds these rows not yet due and does not send them a second time.
        $ids = $rows->pluck('id')->all();

        if (DB::table('indexnow_urls')->whereIn('id', $ids)->whereNull('sent_at')->where('next_attempt_at', '<=', now())->update(['next_attempt_at' => now()->addMinutes(config()->integer('seo.indexnow.lease_minutes', 5))]) === 0) {
            return 0;
        }

        $site = rtrim($this->general->site_url, '/');

        try {
            $response = Http::asJson()->timeout(config()->integer('seo.indexnow.timeout_seconds'))->post(config()->string('seo.indexnow.endpoint'), [
                'host' => (string) parse_url($site, PHP_URL_HOST), 'key' => $this->key(), 'keyLocation' => $site.'/'.$this->key().'.txt', 'urlList' => $rows->pluck('url')->all(),
            ]);
            $status = $response->status();
        } catch (Throwable $exception) {
            report($exception);
            $status = config()->integer('seo.indexnow.transport_error_status');
        }

        if ($status === 200 || $status === 202) {
            DB::table('indexnow_urls')->whereIn('id', $ids)->update(['sent_at' => now(), 'pending_key' => null, 'last_status' => (string) $status]);

            return count($ids);
        }

        $retryable = $status === 429 || $status >= 500;

        foreach ($rows as $row) {
            $attempts = (int) $row->attempts + 1;
            $giveUp = ! $retryable || $attempts >= config()->integer('seo.indexnow.max_attempts');
            DB::table('indexnow_urls')->where('id', $row->id)->update([
                'attempts' => $attempts, 'last_status' => (string) $status,
                'pending_key' => $giveUp ? null : DB::raw('pending_key'),
                'next_attempt_at' => now()->addSeconds(config()->integer('seo.indexnow.batch_seconds') * (2 ** ($attempts - 1))),
            ]);
        }

        if (! $retryable) {
            $this->warnAdmins($status);
        }

        return 0;
    }

    private function warnAdmins(int $status): void
    {
        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', [StaffRole::Admin->value, StaffRole::SuperAdmin->value]))->get() as $admin) {
            app(StaffInbox::class)->deliver($admin, new StaffNotice((string) __('admin.indexnow.rejected', ['status' => $status]), StaffNoticeLevel::Danger));
        }
    }
}
