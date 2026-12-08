<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Exceptions\Routing\RedirectLoopException;
use App\Models\NotFoundHit;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Routing\RedirectManager;
use Illuminate\Support\Facades\DB;

/**
 * Closing a not-found path (SEO-45): it is closed once, either by sending it somewhere with a 301 or by dismissing it.
 */
final readonly class NotFoundHitResolution
{
    public function __construct(private RedirectManager $redirects, private AuditLogger $audit) {}

    public function isOpen(NotFoundHit $hit): bool
    {
        return $hit->resolved_at === null;
    }

    /**
     * @return bool false when the path was already closed
     */
    public function dismiss(NotFoundHit $hit, User $actor): bool
    {
        if (! $this->isOpen($hit)) {
            return false;
        }

        $hit->forceFill(['resolved_at' => now()])->save();
        $this->audit->record('routing', 'not_found_dismissed', 'Not-found path dismissed', ['path' => $hit->path], $hit, $actor);

        return true;
    }

    /**
     * Puts a dismissed path back on the list. A redirected one stays closed: its redirect still answers.
     */
    public function reopen(NotFoundHit $hit, User $actor): bool
    {
        if ($this->isOpen($hit) || $hit->getAttribute('redirect_id') !== null) {
            return false;
        }

        $hit->forceFill(['resolved_at' => null])->save();
        $this->audit->record('routing', 'not_found_reopened', 'Not-found path reopened', ['path' => $hit->path], $hit, $actor);

        return true;
    }

    /**
     * Says the page was removed for good: the path answers 410 from now on (BT-03).
     *
     * @return bool false when the path was already closed
     */
    public function gone(NotFoundHit $hit, User $actor): bool
    {
        if (! $this->isOpen($hit)) {
            return false;
        }

        DB::transaction(function () use ($hit, $actor): void {
            $redirect = $this->redirects->markGone($hit->path, $actor->id);

            $hit->forceFill(['resolved_at' => now(), 'redirect_id' => $redirect->id])->save();
        });
        $this->audit->record('routing', 'not_found_gone', 'Not-found path marked as gone', ['path' => $hit->path], $hit, $actor);

        return true;
    }

    /**
     * @return bool false when the path was already closed
     *
     * @throws RedirectLoopException
     */
    public function redirect(NotFoundHit $hit, string $target, User $actor): bool
    {
        if (! $this->isOpen($hit)) {
            return false;
        }

        DB::transaction(function () use ($hit, $target, $actor): void {
            $redirect = $this->redirects->create($hit->path, $target, 'manual', 301, $actor->id);

            $hit->forceFill(['resolved_at' => now(), 'redirect_id' => $redirect->id])->save();
        });

        return true;
    }
}
