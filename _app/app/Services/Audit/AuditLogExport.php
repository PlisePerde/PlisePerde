<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Models\Activity;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Reports\SpreadsheetText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The filtered audit log as a CSV file (DB-04). The download itself is an audit entry that says how many rows left and under which
 * filters; every cell is protected against running as a formula (SEC-54). Group, event, description and record kind are written in
 * the panel's Turkish words like the screens; the file is for people, not for a machine (ADR-0726 keeps machine formats technical).
 */
final readonly class AuditLogExport
{
    private const int CHUNK = 500;

    public function __construct(private AuditLogger $audit, private ShopClock $clock) {}

    /**
     * Writes the newest rows of the query, at most the configured limit, to the open stream.
     *
     * @param  Builder<covariant Model>  $query  the list's filtered query
     * @param  array<string, mixed>  $filters  the filters as chosen, for the audit entry
     * @param  resource  $out
     */
    public function write(Builder $query, array $filters, User $actor, $out): void
    {
        $limit = config()->integer('audit_archive.export_row_limit');
        $ids = (clone $query)->reorder()->orderByDesc('activity_log.id')->limit($limit)->pluck('activity_log.id')->all();
        $this->audit->record('security', 'audit_log_exported', 'Audit log exported', ['rows' => count($ids), 'filters' => $this->chosen($filters)], null, $actor);

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map(static fn (string $column): string => (string) __('audit_export.columns.'.$column), ['id', 'at', 'log', 'event', 'description', 'actor', 'subject', 'changes', 'properties']), ';', '"', '');

        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            foreach (Activity::query()->with(['causer', 'subject'])->whereKey($chunk)->orderByDesc('id')->get() as $entry) {
                fputcsv($out, SpreadsheetText::row($this->row($entry)), ';', '"', '');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function row(Activity $entry): array
    {
        return [
            (string) $entry->getAttribute('public_id'),
            $entry->created_at === null ? '' : $this->clock->panelDateTime($entry->created_at),
            AuditLabels::log($entry->log_name),
            AuditLabels::event($entry->event),
            $this->description($entry),
            (string) AuditCauserLabel::of($entry->causer),
            $this->subjectOf($entry),
            $this->json($entry->getAttribute('attribute_changes')),
            $this->json($entry->getAttribute('properties')),
        ];
    }

    /** The record's kind and public id; the internal id never leaves (ADM-03). */
    private function subjectOf(Activity $entry): string
    {
        $publicId = $entry->subject?->getAttribute('public_id');

        return trim(($entry->subject_type === null ? '' : AuditLabels::subjectType($entry->subject_type)).' '.(is_string($publicId) ? $publicId : ''));
    }

    /**
     * The stored description is a short developer phrase in English ("Record page opened"); the file reads the event's Turkish
     * sentence instead, the one the screens show. Only an entry whose event has no label keeps the stored phrase.
     */
    private function description(Activity $entry): string
    {
        $event = (string) $entry->event;

        return $event !== '' && trans()->has('audit_log.events.'.$event) ? AuditLabels::event($event) : (string) $entry->description;
    }

    private function json(mixed $value): string
    {
        $array = $value instanceof Collection ? $value->all() : (array) $value;

        return $array === [] ? '' : (string) json_encode($array, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed> only the filters that hold a value
     */
    private function chosen(array $filters): array
    {
        return array_filter(array_map(static fn (mixed $filter): mixed => is_array($filter) ? array_filter($filter, filled(...)) : $filter, $filters), filled(...));
    }
}
