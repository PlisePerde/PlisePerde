<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Enums\ReturnFileKind;
use App\Exceptions\Returns\ReturnRequestException;
use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;

/**
 * The private files of a return (IAD-16, IAD-17): uploads are checked by content against `security.allowed_upload_mimes`
 * and the upload size limit, photos are re-encoded (no EXIF position, no embedded payload), and every kept file has a
 * `return_files` row so staff can open it.
 */
final readonly class ReturnFiles
{
    private const string DISK = 'local';

    private const string FOLDER = 'returns';

    private const string PDF = 'application/pdf';

    public function __construct(private ReturnPhotos $photos, private SecuritySettings $security) {}

    private const array IMAGES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * Detected content types accepted for this kind: the photo types `security.allowed_upload_mimes` allows (all of them while
     * the setting is empty), plus PDF for reports and receipts.
     *
     * @return list<string>
     */
    public function acceptedMimes(ReturnFileKind $kind): array
    {
        $allowed = array_values(array_filter(array_map(strval(...), $this->security->allowed_upload_mimes ?? [])));
        $images = $allowed === [] ? self::IMAGES : array_values(array_intersect(self::IMAGES, $allowed));

        return $kind->acceptsPdf() ? [...$images, self::PDF] : $images;
    }

    /**
     * Moves temporary uploads into the return's folder and records them; anything outside the temporary folder is ignored.
     *
     * @param  list<string>  $temporaryPaths  paths on the private disk written by an upload field
     * @return int files kept
     *
     * @throws ReturnRequestException a report or receipt whose content is not accepted
     */
    public function attach(string $returnPublicId, ReturnFileKind $kind, array $temporaryPaths, ?int $userId): int
    {
        $returnId = (int) DB::table('returns')->where('public_id', $returnPublicId)->firstOrFail(['id'])->id;
        $stored = $kind->acceptsPdf() ? $this->keepDocuments($returnPublicId, $kind, $temporaryPaths) : $this->keepPhotos($returnPublicId, $kind, $temporaryPaths);

        foreach ($stored as $path) {
            DB::table('return_files')->insert(['return_id' => $returnId, 'kind' => $kind->value, 'path' => $path, 'mime_type' => (string) Storage::disk(self::DISK)->mimeType($path), 'uploaded_by_user_id' => $userId, 'created_at' => now()]);
        }

        return count($stored);
    }

    /**
     * @return list<stdClass> rows of `return_files`, oldest first
     */
    public function of(int $returnId): array
    {
        return array_values(DB::table('return_files')->where('return_id', $returnId)->orderBy('id')->get()->all());
    }

    /**
     * @param  list<string>  $temporaryPaths
     * @return list<string>
     */
    private function keepPhotos(string $returnPublicId, ReturnFileKind $kind, array $temporaryPaths): array
    {
        $disk = Storage::disk(self::DISK);

        foreach ($temporaryPaths as $path) {
            if ($this->isTemporary($path) && $disk->exists($path) && ! $this->fits($path, $kind)) {
                $disk->delete(array_values(array_filter($temporaryPaths, $this->isTemporary(...))));

                throw ReturnRequestException::fileInvalid();
            }
        }

        return $this->photos->store($returnPublicId, $temporaryPaths);
    }

    /**
     * Reports and receipts are kept as sent when they are PDFs; images go through the same re-encoding as photos.
     *
     * @param  list<string>  $temporaryPaths
     * @return list<string>
     */
    private function keepDocuments(string $returnPublicId, ReturnFileKind $kind, array $temporaryPaths): array
    {
        $disk = Storage::disk(self::DISK);
        $images = [];
        $stored = [];

        foreach (array_filter($temporaryPaths, fn (string $path): bool => $this->isTemporary($path) && $disk->exists($path)) as $path) {
            if (! $this->fits($path, $kind)) {
                $disk->delete(array_values(array_filter($temporaryPaths, $this->isTemporary(...))));

                throw ReturnRequestException::fileInvalid();
            }

            if ($disk->mimeType($path) !== self::PDF) {
                $images[] = $path;

                continue;
            }

            $final = self::FOLDER.'/'.$returnPublicId.'/'.Str::uuid().'.pdf';
            $disk->move($path, $final);
            $stored[] = $final;
        }

        return [...$stored, ...$this->photos->store($returnPublicId, $images)];
    }

    private function isTemporary(string $path): bool
    {
        return str_starts_with($path, self::FOLDER.'/tmp/') && ! str_contains($path, '..');
    }

    private function fits(string $path, ReturnFileKind $kind): bool
    {
        $disk = Storage::disk(self::DISK);

        return in_array((string) $disk->mimeType($path), $this->acceptedMimes($kind), true) && $disk->size($path) <= $this->security->uploadFieldLimitKilobytes() * 1024;
    }
}
