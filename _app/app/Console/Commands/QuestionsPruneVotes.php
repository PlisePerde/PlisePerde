<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Questions\ProductQuestionService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('questions:prune-votes')]
#[Description('Delete product_question_votes rows older than reviews.vote_retention_days (docs/04-database/data-retention.md)')]
final class QuestionsPruneVotes extends Command
{
    public function handle(ProductQuestionService $questions): int
    {
        $days = config('reviews.vote_retention_days');

        if (! is_int($days) || $days < 1) {
            $this->components->info('No retention period is set; nothing deleted.');

            return self::SUCCESS;
        }

        $this->components->info($questions->pruneVotes($days).' question votes deleted.');

        return self::SUCCESS;
    }
}
