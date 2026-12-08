<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Localization\TurkishText;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Repairs text that a language-blind lowercase call left behind ("İ" turned into "i" plus the combining dot U+0307) and
 * brings it to Unicode NFC (turkish-writing.md, boundary cases). Reports by default; writes only with --apply.
 */
#[Signature('text:repair-dotted-i {--apply : Write the repaired values}')]
#[Description('Find (and with --apply repair) stored text that holds "i" followed by a combining dot')]
final class TextRepairDottedI extends Command
{
    /** Table => text columns people or imports type into. */
    private const array COLUMNS = [
        'product_translations' => ['name', 'short_description', 'description', 'name_folded'],
        'category_translations' => ['name', 'description'],
        'page_translations' => ['title', 'summary'],
        'post_translations' => ['title', 'excerpt'],
        'users' => ['name', 'first_name', 'last_name'],
    ];

    private const int CHUNK = 500;

    public function handle(TurkishText $text): int
    {
        $apply = $this->option('apply') === true;
        $total = 0;

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $count = 0;

                DB::table($table)->select(['id', $column])->whereNotNull($column)->chunkById(self::CHUNK, static function ($rows) use ($text, $table, $column, $apply, &$count): void {
                    foreach ($rows as $row) {
                        $value = (string) $row->{$column};
                        $repaired = $text->repair($value);

                        if ($repaired === $value) {
                            continue;
                        }

                        $count++;

                        if ($apply) {
                            DB::table($table)->where('id', $row->id)->update([$column => $repaired]);
                        }
                    }
                });

                if ($count > 0) {
                    $this->components->twoColumnDetail($table.'.'.$column, (string) $count);
                    $total += $count;
                }
            }
        }

        $this->components->info($total === 0 ? 'No broken text found.' : ($apply ? "Repaired {$total} values." : "{$total} values need repair; run again with --apply."));

        return self::SUCCESS;
    }
}
