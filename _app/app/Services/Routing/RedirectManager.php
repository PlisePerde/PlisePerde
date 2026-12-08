<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Exceptions\Routing\RedirectLoopException;
use App\Models\Redirect;
use App\Services\Cache\CacheVersions;
use App\ValueObjects\ResolvedRedirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Writes redirects so a visitor never meets a chain or a loop (CRW-06): A→B plus B→C becomes A→C,
 * and a redirect that would end where it starts is refused.
 */
final readonly class RedirectManager
{
    private const int MAX_CHAIN = 20;

    public function __construct(private CacheVersions $versions) {}

    /**
     * A path that is gone for good answers 410 and leads nowhere.
     */
    public function markGone(string $sourcePath, ?int $userId = null): Redirect
    {
        return DB::transaction(static fn (): Redirect => Redirect::query()->updateOrCreate(
            ['source_path' => $sourcePath],
            ['target_path' => null, 'status_code' => 410, 'reason' => 'manual', 'created_by_user_id' => $userId],
        ));
    }

    public function create(string $sourcePath, string $targetPath, string $reason = 'slug_changed', int $status = 301, ?int $userId = null): Redirect
    {
        return DB::transaction(function () use ($sourcePath, $targetPath, $reason, $status, $userId): Redirect {
            $finalTarget = $this->finalTarget($targetPath);

            if ($finalTarget === $sourcePath) {
                throw RedirectLoopException::between($sourcePath, $targetPath);
            }

            $this->repoint($sourcePath, $finalTarget);

            return Redirect::query()->updateOrCreate(
                ['source_path' => $sourcePath],
                ['target_path' => $finalTarget, 'status_code' => $status, 'reason' => $reason, 'created_by_user_id' => $userId],
            );
        });
    }

    /**
     * Whether a redirect from `$source` to `$target` would come back to where it starts.
     */
    public function wouldLoop(string $source, string $target, ?Redirect $record = null): bool
    {
        return $this->finalTarget($target, $record?->getKey()) === $source;
    }

    /**
     * Saves a redirect an editor created or changed, by the same rules as every other writer (YON-15): the target is followed to
     * the end of its chain, redirects that led to the source are repointed there, and a loop is refused.
     *
     * @param  array<string, mixed>  $attributes  source_path, target_path, status_code and any other redirect column
     */
    public function save(?Redirect $record, array $attributes): Redirect
    {
        return DB::transaction(function () use ($record, $attributes): Redirect {
            $source = (string) ($attributes['source_path'] ?? $record?->source_path);
            $status = (int) ($attributes['status_code'] ?? $record->status_code ?? 301);
            $target = null;

            if ($status !== ResolvedRedirect::GONE) {
                $requested = (string) ($attributes['target_path'] ?? $record?->target_path);
                $target = $this->finalTarget($requested, $record?->getKey());

                if ($target === $source) {
                    throw RedirectLoopException::between($source, $requested);
                }
            }

            $record ??= new Redirect;
            /** @var array<model-property<Redirect>, mixed> $values */
            $values = ['source_path' => $source, 'target_path' => $target, 'status_code' => $status] + $attributes;
            $record->fill($values)->save();
            $this->repoint($source, $target, $record->getKey());

            return $record;
        });
    }

    public function gone(string $sourcePath, string $reason = 'product_removed'): Redirect
    {
        return DB::transaction(function () use ($sourcePath, $reason): Redirect {
            $this->repoint($sourcePath, null, null, $reason);

            return Redirect::query()->updateOrCreate(['source_path' => $sourcePath], ['target_path' => null, 'status_code' => ResolvedRedirect::GONE, 'reason' => $reason]);
        });
    }

    /**
     * An address stopped existing: every redirect that led to it now leads to `$replacement`, or answers 410 when there is none,
     * so no 301 is left pointing at a missing page.
     */
    public function retire(string $path, ?string $replacement = null): void
    {
        DB::transaction(fn () => $this->repoint($path, $replacement, null, 'product_removed'));
    }

    /**
     * Removes the redirect of a path that is live again (a slug returning to an old value).
     */
    public function forget(string $sourcePath): void
    {
        Redirect::query()->where('source_path', $sourcePath)->delete();
    }

    private function finalTarget(string $path, mixed $ignore = null): string
    {
        $current = $path;

        for ($hops = 0; $hops < self::MAX_CHAIN; $hops++) {
            $next = Redirect::query()->where('source_path', $current)->when($ignore !== null, static fn (Builder $query) => $query->whereKeyNot($ignore))->value('target_path');

            if (! is_string($next)) {
                return $current;
            }

            $current = $next;
        }

        return $current;
    }

    /**
     * Points every redirect that led to `$from` at `$to` (410 when there is no `$to`). A row that would then lead to itself is
     * dropped: its address is the destination now.
     */
    private function repoint(string $from, ?string $to, mixed $ignore = null, ?string $goneReason = null): void
    {
        $leading = Redirect::query()->where('target_path', $from)->when($ignore !== null, static fn (Builder $query) => $query->whereKeyNot($ignore));

        if ($to === null) {
            $leading->update(['target_path' => null, 'status_code' => ResolvedRedirect::GONE] + ($goneReason === null ? [] : ['reason' => $goneReason]));
            $this->versions->bumpAfterCommit(CacheVersions::REDIRECTS);

            return;
        }

        (clone $leading)->where('source_path', $to)->delete();
        $leading->update(['target_path' => $to]);
        // A query-builder update raises no model event, so the resolver cache is dropped here.
        $this->versions->bumpAfterCommit(CacheVersions::REDIRECTS);
    }
}
