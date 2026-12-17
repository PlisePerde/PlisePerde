<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Models\Option;

/**
 * The readable folder every file sits in (ICR-37, ADR-0812) and which file name is still free there. The pictures of
 * `uploads.readable_folders` are shown as stored, with their own version list; every other file goes to its folder of
 * `uploads.named_folders`. A folder is shared, so a taken name gets a number instead of overwriting another file.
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

    /**
     * The folder on the media disk a file of this model and collection sits in, without a trailing slash.
     */
    public function folderOf(?string $modelType, string $collection): string
    {
        $readable = $this->for($modelType, $collection);

        if ($readable !== null) {
            return $readable['folder'];
        }

        if ($modelType === Option::class && $collection === Option::CERTIFICATE_COLLECTION) {
            return config()->string('uploads.certificate_folder');
        }

        /** @var array<string, string|array<string, string>> $named */
        $named = config('uploads.named_folders');
        $folder = $named[(string) $modelType] ?? null;

        if (is_array($folder)) {
            $folder = $folder[$collection] ?? null;
        }

        return is_string($folder) ? $folder : config()->string('uploads.other_folder');
    }

    /**
     * Every readable folder a file can sit in, for the route that answers an old address inside one of them.
     *
     * @return list<string>
     */
    public function all(): array
    {
        /** @var array<string, array{folder: string}> $readable */
        $readable = config('uploads.readable_folders');
        /** @var array<string, string|array<string, string>> $named */
        $named = config('uploads.named_folders');
        $folders = array_column($readable, 'folder');

        foreach ($named as $folder) {
            array_push($folders, ...(is_array($folder) ? array_values($folder) : [$folder]));
        }

        $folders[] = config()->string('uploads.certificate_folder');
        $folders[] = config()->string('uploads.other_folder');

        return array_values(array_unique($folders));
    }

    public function freeName(string $modelType, string $collection, string $fileName, ?int $exceptId = null): string
    {
        $folder = $this->folderOf($modelType, $collection);
        $base = pathinfo($fileName, PATHINFO_FILENAME);
        $name = $fileName;

        for ($number = 2; $this->taken($folder, $name, $exceptId); $number++) {
            $name = $base.'-'.$number.'.'.pathinfo($fileName, PATHINFO_EXTENSION);
        }

        return $name;
    }

    /**
     * The first free name of a numbered series in the folder: `base-1.ext`, `base-2.ext`… (the gallery pictures, spec 095).
     */
    public function numberedName(string $modelType, string $collection, string $base, string $extension): string
    {
        $folder = $this->folderOf($modelType, $collection);

        $number = 1;

        while ($this->taken($folder, $base.'-'.$number.'.'.$extension, null)) {
            $number++;
        }

        return $base.'-'.$number.'.'.$extension;
    }

    /**
     * Another file of the same folder already has this name; files of different models may share a folder.
     */
    private function taken(string $folder, string $name, ?int $exceptId): bool
    {
        return Media::query()->where('file_name', $name)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->get(['id', 'model_type', 'collection_name'])
            ->contains(fn (Media $media): bool => $this->folderOf($media->model_type, $media->collection_name) === $folder);
    }
}
