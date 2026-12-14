<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PageTranslation;
use App\Services\Content\WritingRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Checks text against the owner's writing rules (docs/01-rules/content-writing.md). With --file it checks one file; without it, the
 * Turkish text of every page. A page with a broken rule is listed, so no text is published without the check (CNT-00).
 */
final class LintContentCommand extends Command
{
    protected $signature = 'content:lint {--file= : A text or HTML file to check} {--mode=article : phrases, label or article} {--locale=tr : The language of the pages to check} {--subject= : The title words of a checked file (the subject of the text)}';

    protected $description = 'Check text against the writing rules (CNT-00..31)';

    public function handle(): int
    {
        $rules = new WritingRules((array) config('content_rules'));
        $mode = (string) $this->option('mode');

        if (is_string($this->option('file')) && $this->option('file') !== '') {
            return $this->report((string) $this->option('file'), $rules->check((string) File::get((string) $this->option('file')), $mode, (string) $this->option('subject')));
        }

        $broken = 0;

        foreach (PageTranslation::query()->where('locale', (string) $this->option('locale'))->orderBy('page_id')->get() as $translation) {
            $html = $this->html((array) ($translation->content_blocks['blocks'] ?? []));
            $broken += $this->report($translation->title, $rules->check($html, $mode, $translation->title));
        }

        $this->line($broken === 0 ? 'No rule is broken.' : $broken.' text(s) break the writing rules.');

        return $broken === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  list<array{rule: string, message: string}>  $found
     */
    private function report(string $name, array $found): int
    {
        if ($found === []) {
            return 0;
        }

        $this->line($name.': '.count($found).' finding(s)');

        foreach (array_slice($found, 0, 40) as $item) {
            $this->line('  '.$item['rule'].' '.$item['message']);
        }

        return 1;
    }

    /**
     * The page blocks as the HTML the rules read: paragraphs, headings, lists and tables; the FAQ list is checked with the SEO panel text.
     *
     * @param  array<int|string, mixed>  $blocks
     */
    private function html(array $blocks): string
    {
        $html = '';

        foreach ($blocks as $block) {
            $html .= match (is_array($block) ? ($block['type'] ?? null) : null) {
                'heading' => '<h2>'.e((string) $block['text']).'</h2>',
                'paragraph' => (string) $block['text'],
                'list' => '<'.($block['ordered'] ? 'ol' : 'ul').'>'.implode('', array_map(static fn (mixed $item): string => '<li>'.e((string) $item).'</li>', (array) $block['items'])).'</'.($block['ordered'] ? 'ol' : 'ul').'>',
                'table' => '<table>'.implode('', array_map(static fn (mixed $row): string => '<tr><td>'.implode('</td><td>', array_map('strval', (array) $row)).'</td></tr>', (array) $block['rows'])).'</table>',
                default => '',
            };
        }

        return $html;
    }
}
