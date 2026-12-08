<?php

declare(strict_types=1);

namespace App\Services\Audit;

use App\Services\Localization\TurkishText;
use Illuminate\Support\Str;

/**
 * The words the audit log uses for a log group, an event and a record kind, shared by the list, the detail view and the CSV export
 * so a person reads the same Turkish everywhere. A key without a translation falls back to its humanised form, never to a raw
 * translation key (ADM-03).
 */
final class AuditLabels
{
    public static function log(?string $log): string
    {
        return self::label('audit_log.logs.', $log);
    }

    public static function event(?string $event): string
    {
        return self::label('audit_log.events.', $event);
    }

    /**
     * The record kind as a Turkish name ("Fatura", not "İnvoice"); a kind without a translation falls back to its humanised class name.
     */
    public static function subjectType(string $type): string
    {
        $key = Str::of($type)->afterLast('\\')->snake()->toString();

        return trans()->has('audit_log.subjects.'.$key) ? (string) __('audit_log.subjects.'.$key) : app(TurkishText::class)->title(str_replace('_', ' ', $key));
    }

    private static function label(string $prefix, ?string $key): string
    {
        if ($key === null || $key === '') {
            return '-';
        }

        return trans()->has($prefix.$key) ? (string) __($prefix.$key) : app(TurkishText::class)->title(str_replace('_', ' ', $key));
    }
}
