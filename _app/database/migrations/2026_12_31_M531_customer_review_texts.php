<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the placeholder store and product review texts with the real customer texts kept in
 * database/seeders/data/reviews/customer-review-texts.json (owner's decision 16.12.2026). Only the author name and the text
 * change; ratings, dates, status, product links and every other column stay as they are.
 *
 * A row is updated only when its id and its current author name both match the JSON, so a database whose review ids differ
 * is left untouched instead of receiving texts meant for other reviews. Going back is not automatic: restore the backup taken
 * before this migration.
 */
return new class extends Migration
{
    private const TEXTS_FILE = 'seeders/data/reviews/customer-review-texts.json';

    public function up(): void
    {
        $texts = json_decode(
            (string) file_get_contents(database_path(self::TEXTS_FILE)),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        $this->replace('store_reviews', $texts['store']);
        $this->replace('reviews', $texts['product']);
    }

    public function down(): void
    {
        // The placeholder texts are not kept anywhere; restore from the backup taken before this migration.
    }

    /**
     * @param  array<int, array{id: int, old_author: string, author: string, body: string}>  $rows
     */
    private function replace(string $table, array $rows): void
    {
        foreach ($rows as $row) {
            DB::table($table)
                ->where('id', $row['id'])
                ->where('author_display_name', $row['old_author'])
                ->update([
                    'author_display_name' => $row['author'],
                    'body' => $row['body'],
                ]);
        }
    }
};
