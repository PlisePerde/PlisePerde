<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Exceptions\Routing\ShortLinkException;
use App\Models\Slug;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use App\Services\Localization\TurkishText;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Short campaign links in the central slug table (URL-54, url-rules.md §12): a root address that cannot clash with content and
 * leads to a page of this site, usually with UTM parameters. A target outside the site is refused (no open redirect).
 */
final readonly class ShortLinks
{
    private const int TARGET_LENGTH = 2048;

    public function __construct(private TurkishText $text, private SlugConflicts $conflicts, private AuditLogger $audit) {}

    /**
     * @param  CarbonInterface|null  $expiresAt  after this moment the address is gone (410); null keeps it open
     *
     * @throws ShortLinkException
     */
    public function save(?Slug $link, string $locale, string $slug, string $target, ?User $actor = null, ?CarbonInterface $expiresAt = null): Slug
    {
        $slug = $this->text->slug($slug, $locale);
        $target = trim($target);
        $own = $link instanceof Slug && $link->locale === $locale ? $link : null;

        if (! SlugFormat::isAllowed($slug)) {
            throw ShortLinkException::slug((string) __('admin_urls.slug.format', ['max' => SlugFormat::maxLength()]));
        }

        $refusal = $own?->slug === $slug ? null : $this->conflicts->describe($slug, $locale, null, $own);

        if ($refusal !== null) {
            throw ShortLinkException::slug($refusal);
        }

        if (! $this->isSitePath($target) || str_starts_with($target, '/'.$slug.'/')) {
            throw ShortLinkException::target((string) __('admin_urls.short_link.bad_target'));
        }

        $saved = DB::transaction(function () use ($link, $locale, $slug, $target, $expiresAt): Slug {
            $link ??= new Slug(['is_reserved' => false]);
            $link->fill(['locale' => $locale, 'slug' => $slug, 'short_link_target' => $target, 'expires_at' => $expiresAt])->save();

            return $link;
        });

        $this->audit->record('content', 'short_link_saved', 'Short link saved', ['locale' => $locale, 'slug' => $slug, 'target' => $target, 'expires_at' => $expiresAt?->toIso8601String()], $saved, $actor);

        return $saved;
    }

    /**
     * @param  bool  $redirect  true keeps the old address working with a permanent redirect to the same page
     */
    public function delete(Slug $link, ?User $actor = null, bool $redirect = false): void
    {
        abort_if($link->short_link_target === null, 404);

        DB::transaction(function () use ($link, $actor, $redirect): void {
            $source = app(ContentUrl::class)->path($link->slug, $link->locale);
            $target = substr((string) $link->short_link_target, 0, strcspn((string) $link->short_link_target, '?#'));
            $this->audit->record('content', 'short_link_deleted', 'Short link deleted', ['locale' => $link->locale, 'slug' => $link->slug, 'redirected' => $redirect, 'clicks' => (int) $link->getAttribute('click_count')], $link, $actor);
            $link->delete();

            if ($redirect) {
                app(RedirectManager::class)->create($source, $target, 'manual', 301, $actor?->id);
            }
        });
    }

    /**
     * A path of this site with optional query: one leading slash, no scheme, host, backslash or control character.
     */
    public function isSitePath(string $target): bool
    {
        return strlen($target) <= self::TARGET_LENGTH && preg_match('#^/(?!/)[^\\\\\x00-\x20\x7f]*$#', $target) === 1;
    }

    /**
     * The total and the count of the shop's day, each by an atomic update that neither moves `updated_at` nor writes an audit row.
     */
    public function countClick(Slug $link): void
    {
        Slug::query()->whereKey($link->getKey())->toBase()->update(['click_count' => DB::raw('click_count + 1'), 'last_clicked_at' => now()]);

        $day = ['slug_id' => $link->getKey(), 'clicked_on' => app(ShopClock::class)->today()];
        DB::table('short_link_daily_clicks')->insertOrIgnore($day + ['clicks' => 0]);
        DB::table('short_link_daily_clicks')->where($day)->increment('clicks');
    }

    /**
     * Clicks of each of the last `$days` shop days, today first, days without a click included.
     *
     * @return array<string, int> ISO date => clicks
     */
    public function dailyClicks(Slug $link, int $days): array
    {
        $today = app(ShopClock::class)->now()->startOfDay();
        $counted = DB::table('short_link_daily_clicks')->where('slug_id', $link->getKey())->where('clicked_on', '>=', $today->subDays($days - 1)->toDateString())->pluck('clicks', 'clicked_on');
        $byDay = [];

        foreach ($counted as $date => $clicks) {
            // Both engines return the date first; SQLite may append a time.
            $byDay[substr((string) $date, 0, 10)] = (int) $clicks;
        }

        $result = [];

        for ($offset = 0; $offset < $days; $offset++) {
            $date = $today->subDays($offset)->toDateString();
            $result[$date] = $byDay[$date] ?? 0;
        }

        return $result;
    }
}
