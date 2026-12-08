<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;

/**
 * Which pictures live in a readable folder (`uploads.readable_folders`) and which file name is still free there. Such a folder
 * is shared, so a taken name gets a number instead of overwriting another picture's file.
 */
final class ReadableFolders
{
    /**
     * @return array{collection: string, folder: string, library_folder: string, max_edge: int, conversions: array<string, int>}|null
     */
    public function for(?string $modelType, string $collection): ?array
    {
        /** @var array<string, array{collection: string, folder: string, library_folder: string, max_edge: int, conversions: array<string, int>}> $folders */
        $folders = config('uploads.readable_folders');
        $entry = $folders[(string) $modelType] ?? null;

        return $entry !== null && $entry['collection'] === $collection ? $entry : null;
    }

    /**
     * The versions a picture gets: the list of its readable folder, otherwise the general one.
     *
     * @return array<string, int> name => width
     */
    public function conversions(?string $modelType, string $collection): array
    {
        /** @var array<string, int> $general */
        $general = config('uploads.conversions');

        return $this->for($modelType, $collection)['conversions'] ?? $general;
    }

    public function freeName(string $modelType, string $collection, string $fileName, ?int $exceptId = null): string
    {
        $base = pathinfo($fileName, PATHINFO_FILENAME);
        $name = $fileName;

        for ($number = 2; $this->taken($modelType, $collection, $name, $exceptId); $number++) {
            $name = $base.'-'.$number.'.'.pathinfo($fileName, PATHINFO_EXTENSION);
        }

        return $name;
    }

    private function taken(string $modelType, string $collection, string $name, ?int $exceptId): bool
    {
        return Media::query()->where('model_type', $modelType)->where('collection_name', $collection)->where('file_name', $name)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))->exists();
    }
}
