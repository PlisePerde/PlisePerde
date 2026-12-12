<?php

declare(strict_types=1);

namespace App\Services\Backup\Dump;

/**
 * Counts the rows a `mysqldump` file holds, table by table. The manifest must describe the dump itself: the dump is a
 * snapshot taken by another connection, so counting the live tables afterwards gives other numbers on a busy database
 * and a restore rehearsal would report differences that are not there.
 *
 * mysqldump writes every INSERT statement on one line (line breaks inside values are escaped), so the file is read line by line.
 */
final class MysqlDumpRowCounter
{
    private const string TABLE_PATTERN = '/^CREATE TABLE `((?:[^`]|``)+)` \($/';

    private const string INSERT_PATTERN = '/^INSERT INTO `((?:[^`]|``)+)`(?: \(.+?\))? VALUES /';

    private const string DEFAULT_DELIMITER_LINE = 'DELIMITER ;';

    /**
     * @return array<string, int> table => rows, including tables without rows
     *
     * @throws DumpFailed
     */
    public function count(string $dumpPath): array
    {
        $handle = fopen($dumpPath, 'rb');

        if ($handle === false) {
            throw new DumpFailed('The dump file could not be read for counting.');
        }

        $counts = [];
        $insideRoutine = false;

        while (($line = fgets($handle)) !== false) {
            $line = rtrim($line, "\r\n");

            // Trigger and routine bodies sit between DELIMITER lines; an INSERT written there is code, not data.
            if (str_starts_with($line, 'DELIMITER ')) {
                $insideRoutine = $line !== self::DEFAULT_DELIMITER_LINE;

                continue;
            }

            if ($insideRoutine) {
                continue;
            }

            if (preg_match(self::TABLE_PATTERN, $line, $match) === 1) {
                $counts[$this->name($match[1])] ??= 0;
            } elseif (preg_match(self::INSERT_PATTERN, $line, $match) === 1) {
                $table = $this->name($match[1]);
                $counts[$table] = ($counts[$table] ?? 0) + $this->tuples($line, strlen($match[0]));
            }
        }

        fclose($handle);
        ksort($counts);

        return $counts;
    }

    private function name(string $quoted): string
    {
        return str_replace('``', '`', $quoted);
    }

    /**
     * Value lists hold literals only, so outside a string every opening parenthesis starts one row.
     */
    private function tuples(string $line, int $offset): int
    {
        $count = 0;
        $length = strlen($line);
        $insideString = false;

        while ($offset < $length) {
            $offset += strcspn($line, $insideString ? "'\\" : "('", $offset);

            if ($offset >= $length) {
                break;
            }

            $character = $line[$offset];

            if (! $insideString) {
                $character === '(' ? $count++ : $insideString = true;
                $offset++;

                continue;
            }

            // A backslash escapes the next character; a doubled quote is a quote inside the string.
            if ($character === '\\' || ($line[$offset + 1] ?? '') === "'") {
                $offset += 2;

                continue;
            }

            $insideString = false;
            $offset++;
        }

        return $count;
    }
}
