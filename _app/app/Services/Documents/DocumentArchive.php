<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\StoredDocument;
use App\Enums\DocumentType;
use App\Exceptions\Documents\DocumentTamperedException;
use App\Services\Audit\AuditLogger;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;

/**
 * Keeps every customer document as the unchangeable file it was first made as (DOK-30): written once to the private disk
 * (DOK-32) with its hash, handed out again byte for byte, never overwritten. One file per record, type, language and
 * version; two requests at once get the same file.
 */
final readonly class DocumentArchive
{
    private const string DISK = 'local';

    private const string FOLDER = 'documents';

    private const int LOCK_SECONDS = 60;

    private const int WAIT_SECONDS = 20;

    public function __construct(private DocumentTranslations $translations, private DocumentFileName $names, private AuditLogger $audit) {}

    /**
     * The stored file of this record, made by `$render` the first time. `$render` returns null when there is nothing to
     * make yet (e.g. an order that is not delivered), and then nothing is stored.
     *
     * @param  Closure(): ?string  $render
     */
    public function remember(DocumentType $type, string $subjectType, int $subjectId, string $locale, string $reference, Closure $render, ?int $userId = null, string $variant = ''): ?StoredDocument
    {
        $existing = $this->find($type, $subjectType, $subjectId, $locale, $variant);

        if ($existing instanceof StoredDocument) {
            return $existing;
        }

        $this->translations->assertComplete($type, $locale);

        return Cache::lock('document:'.$type->value.':'.$subjectType.':'.$subjectId.':'.$locale.':'.$variant, self::LOCK_SECONDS)->block(self::WAIT_SECONDS, function () use ($type, $subjectType, $subjectId, $locale, $reference, $render, $userId, $variant): ?StoredDocument {
            $existing = $this->find($type, $subjectType, $subjectId, $locale, $variant);

            if ($existing instanceof StoredDocument) {
                return $existing;
            }

            $bytes = $render();

            if ($bytes === null) {
                return null;
            }

            return $this->store($type, $subjectType, $subjectId, $locale, $reference, $bytes, $userId, $variant);
        });
    }

    /**
     * The stored file, checked against its hash; null when none exists (or it was removed under the retention rules).
     */
    public function find(DocumentType $type, string $subjectType, int $subjectId, string $locale, string $variant = ''): ?StoredDocument
    {
        $row = DB::table('generated_documents')->where('documentable_type', $subjectType)->where('documentable_id', $subjectId)
            ->where('type', $type->value)->where('locale', $locale)->where('variant_key', $variant)->first();

        return $row === null ? null : $this->read($row);
    }

    public function markSent(StoredDocument $document): void
    {
        DB::table('generated_documents')->where('public_id', $document->publicId)->whereNull('sent_at')->update(['sent_at' => now()]);
    }

    /**
     * Removes the stored files that are no legal record, for a user whose account is anonymised (DOK-34); the row stays
     * as the proof that the file existed.
     *
     * @return int files removed
     */
    public function purgeForUser(int $userId): int
    {
        $rows = DB::table('generated_documents')->where('user_id', $userId)->whereNull('purged_at')
            ->whereIn('type', array_values(array_map(static fn (DocumentType $type): string => $type->value, array_filter(DocumentType::cases(), static fn (DocumentType $type): bool => ! $type->isLegalRecord()))))
            ->get(['id', 'storage_key']);

        foreach ($rows as $row) {
            Storage::disk(self::DISK)->delete((string) $row->storage_key);
            DB::table('generated_documents')->where('id', $row->id)->update(['storage_key' => null, 'purged_at' => now()]);
        }

        return $rows->count();
    }

    private function read(stdClass $row): ?StoredDocument
    {
        if ($row->storage_key === null) {
            return null;
        }

        $bytes = Storage::disk(self::DISK)->get((string) $row->storage_key);

        if ($bytes === null || ! hash_equals((string) $row->sha256, hash('sha256', $bytes))) {
            $exception = DocumentTamperedException::of((string) $row->public_id);
            report($exception);

            throw $exception;
        }

        return new StoredDocument((string) $row->public_id, (string) $row->file_name, $bytes, (string) $row->sha256);
    }

    private function store(DocumentType $type, string $subjectType, int $subjectId, string $locale, string $reference, string $bytes, ?int $userId, string $variant): StoredDocument
    {
        $publicId = Str::upper((string) Str::ulid());
        $path = self::FOLDER.'/'.$type->value.'/'.$publicId.'.pdf';
        $hash = hash('sha256', $bytes);
        $name = $this->names->for($type, $reference, $locale);
        Storage::disk(self::DISK)->put($path, $bytes);

        try {
            DB::table('generated_documents')->insert([
                'public_id' => $publicId, 'documentable_type' => $subjectType, 'documentable_id' => $subjectId, 'type' => $type->value,
                'locale' => $locale, 'variant_key' => $variant, 'user_id' => $userId, 'storage_key' => $path, 'sha256' => $hash,
                'file_name' => $name, 'generated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            Storage::disk(self::DISK)->delete($path);

            return $this->find($type, $subjectType, $subjectId, $locale, $variant) ?? throw DocumentTamperedException::of($publicId);
        }

        $this->audit->record('documents', 'generated', 'Customer document stored', ['document' => $type->value, 'public_id' => $publicId, 'locale' => $locale, 'sha256' => $hash]);

        return new StoredDocument($publicId, $name, $bytes, $hash);
    }
}
