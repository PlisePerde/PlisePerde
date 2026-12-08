<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

/**
 * What one run of the content texts did: what it wrote, what it found already in place and what it left alone, with the reason.
 */
final class TextReport
{
    /** @var list<string> */
    private array $written = [];

    /** @var list<string> */
    private array $skipped = [];

    private int $unchanged = 0;

    public function written(string $line): void
    {
        $this->written[] = $line;
    }

    public function skipped(string $line): void
    {
        $this->skipped[] = $line;
    }

    public function unchanged(): void
    {
        $this->unchanged++;
    }

    /**
     * @return list<string>
     */
    public function writtenLines(): array
    {
        return $this->written;
    }

    /**
     * @return list<string>
     */
    public function skippedLines(): array
    {
        return $this->skipped;
    }

    public function unchangedCount(): int
    {
        return $this->unchanged;
    }
}
