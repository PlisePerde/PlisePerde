<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Page;
use App\Models\Post;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Publishes the drafts whose time has come (ICR-07). The record is saved through its model, so the page cache is renewed and the
 * address is announced to search engines like any other publication; the sitemap and the `.md` mirror are built on request.
 */
final readonly class ScheduledPublisher
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @return int how many pages and posts were published
     */
    public function publishDue(): int
    {
        $published = 0;

        foreach ([Page::class, Post::class] as $model) {
            foreach ($model::query()->where('status', PublicationStatus::Draft->value)->whereNotNull('publish_at')->where('publish_at', '<=', now())->orderBy('publish_at')->pluck('id') as $id) {
                $published += $this->publish($model, (int) $id) ? 1 : 0;
            }
        }

        return $published;
    }

    /**
     * @param  class-string<Page|Post>  $model
     */
    private function publish(string $model, int $id): bool
    {
        $record = DB::transaction(static function () use ($model, $id): Page|Post|null {
            // Locked and read again, so an editor who cancelled the schedule a moment ago wins.
            $record = $model::query()->whereKey($id)->lockForUpdate()->first();

            if ($record === null || $record->status !== PublicationStatus::Draft || $record->publish_at === null || $record->publish_at->isFuture()) {
                return null;
            }

            $due = $record->publish_at;
            $record->forceFill(['status' => PublicationStatus::Published, 'published_at' => $record->published_at ?? $due, 'publish_at' => null])->save();

            if ($due->diffInMinutes(now()) >= config()->integer('content.schedule_lag_warning_minutes')) {
                Log::warning('Scheduled content was published late.', ['type' => class_basename($model), 'public_id' => $record->public_id, 'due' => $due->toIso8601String()]);
            }

            return $record;
        });

        if ($record === null) {
            return false;
        }

        $this->audit->record('content', 'scheduled_content_published', 'Scheduled content published', ['type' => class_basename($model), 'record' => $record->public_id], $record);

        return true;
    }
}
