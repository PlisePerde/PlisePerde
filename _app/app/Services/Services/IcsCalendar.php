<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Settings\GeneralSettings;
use Carbon\CarbonInterface;

/**
 * A one-event iCalendar file (RFC 5545), times in UTC so every calendar app shows the visit in the reader's own zone (HZM-26).
 * The product identifier and the host of the event id come from the brand settings, never from `.env` (BRM-01).
 */
final readonly class IcsCalendar
{
    private const int LINE_OCTETS = 75;

    public function __construct(private GeneralSettings $general) {}

    public function event(string $uid, string $summary, CarbonInterface $start, CarbonInterface $end): string
    {
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//'.$this->escape($this->general->brand_name).'//Appointments//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT', 'UID:'.$uid.'@'.$this->host(),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'), 'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'), 'DTEND:'.$end->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape($summary), 'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function host(): string
    {
        $host = parse_url($this->general->site_url, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'localhost';
    }

    /**
     * RFC 5545 §3.1: a content line is at most 75 octets; longer ones continue on the next line after one space, and a multi-byte
     * character is never cut in the middle.
     */
    private function fold(string $line): string
    {
        $parts = [];
        $current = '';
        $limit = self::LINE_OCTETS;

        foreach (mb_str_split($line) as $character) {
            if (strlen($current) + strlen($character) > $limit) {
                $parts[] = $current;
                $current = '';
                $limit = self::LINE_OCTETS - 1;
            }

            $current .= $character;
        }

        $parts[] = $current;

        return implode("\r\n ", $parts);
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\r", "\n"], ['\\\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }
}
