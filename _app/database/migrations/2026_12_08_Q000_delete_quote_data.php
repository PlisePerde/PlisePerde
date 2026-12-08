<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data step of the quote removal (ADR-0713), run before the schema step `2026_12_08_Q001_drop_quote_tables.php`: orders of the removed
 * sources become ordinary storefront orders, stored quote documents are deleted with their files, and the old customer-panel address
 * answers 410. Back up the database first: deleted documents and the source of converted orders cannot come back; `down()` only
 * takes the 410 row back.
 */
return new class extends Migration
{
    private const string DOCUMENT_DISK = 'local';

    private const string QUOTE_PANEL_PATH = '/teklifler/';

    public function up(): void
    {
        $this->removeDataOfQuotes();
        $this->answerGone();
    }

    public function down(): void
    {
        DB::table('redirects')->where('source_path', self::QUOTE_PANEL_PATH)->delete();
    }

    private function removeDataOfQuotes(): void
    {
        DB::table('orders')->whereIn('source', ['quote', 'admin_quick'])->update(['source' => 'storefront']);

        $documents = DB::table('generated_documents')->where(static fn ($query) => $query->whereIn('type', ['quote', 'project_quote'])->orWhereIn('documentable_type', ['quote', 'project_request']));

        foreach ($documents->pluck('storage_key') as $key) {
            if (is_string($key) && $key !== '') {
                Storage::disk(self::DOCUMENT_DISK)->delete($key);
            }
        }

        $documents->delete();
        DB::table('outbox_messages')->where('topic', 'like', 'quote.%')->delete();
        DB::table('saved_table_views')->whereIn('screen', ['quote', 'quotes'])->delete();
        DB::table('text_overrides')->where(static fn ($query) => $query->where('text_key', 'like', 'mail.quote.%')->orWhere('text_key', 'like', 'store.quote.%')->orWhere('text_key', 'like', 'documents.quote.%'))->delete();
    }

    private function answerGone(): void
    {
        DB::table('redirects')->updateOrInsert(['source_path' => self::QUOTE_PANEL_PATH], [
            'public_id' => (string) Str::ulid(), 'locale' => null, 'target_path' => null, 'status_code' => 410, 'reason' => 'manual',
            'hit_count' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
};
