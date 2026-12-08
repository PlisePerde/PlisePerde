<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data step of the project request removal (ADR-0714), run before the schema step `2026_12_08_P001_drop_project_request_tables.php`:
 * the archived project quote PDFs and their files, the uploaded request files on the private disk, the permission rows of the screen
 * and its grants are deleted for good; the five former public addresses answer 410 Gone. `down()` only takes the 410 rows back.
 */
return new class extends Migration
{
    private const string DISK = 'local';

    private const string UPLOAD_DIRECTORY = 'projects';

    /** The public project request page of every language (config/store_pages.php before its removal). */
    private const array GONE_PATHS = ['/kurumsal-teklif/', '/en/project-quote/', '/de/projektanfrage/', '/fr/devis-projet/', '/nl/projectofferte/'];

    public function up(): void
    {
        $this->deleteArchivedQuotes();
        Storage::disk(self::DISK)->deleteDirectory(self::UPLOAD_DIRECTORY);
        $this->markAddressesGone();

        $ids = DB::table('permissions')->where('name', 'like', '%:ProjectRequest')->pluck('id')->all();

        if ($ids !== []) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }

    public function down(): void
    {
        DB::table('redirects')->whereIn('source_path', self::GONE_PATHS)->delete();
    }

    private function markAddressesGone(): void
    {
        $now = now();

        foreach (self::GONE_PATHS as $path) {
            DB::table('redirects')->updateOrInsert(['source_path' => $path], [
                'public_id' => Str::upper((string) Str::ulid()), 'target_path' => null, 'status_code' => 410, 'reason' => 'manual',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    /**
     * The project quote PDFs are private files; the rows and the files leave together.
     */
    private function deleteArchivedQuotes(): void
    {
        $rows = DB::table('generated_documents')->where(static function ($query): void {
            $query->where('type', 'project_quote')->orWhere('documentable_type', 'project_request');
        });

        foreach ((clone $rows)->whereNotNull('storage_key')->pluck('storage_key') as $key) {
            Storage::disk(self::DISK)->delete((string) $key);
        }

        $rows->delete();
    }
};
