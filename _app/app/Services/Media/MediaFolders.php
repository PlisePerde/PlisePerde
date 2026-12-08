<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Exceptions\Media\MediaException;
use App\Models\Media;
use App\Models\MediaFolder;
use Illuminate\Support\Facades\DB;

/**
 * The virtual folder tree (ICR-42): cycle and same-name checks live here because the database cannot hold them (root names are
 * NULL-parented) and moving a folder never touches a file on disk.
 */
final class MediaFolders
{
    private const string INDENT = '— ';

    /** @var array<int, array{parent: int|null, name: string}>|null every folder, read once per instance so a list prints many paths with one query */
    private ?array $tree = null;

    public function create(string $name, ?MediaFolder $parent): MediaFolder
    {
        $name = trim($name);
        $this->assertNameFree($name, $parent?->id, null);

        $folder = MediaFolder::query()->create(['parent_id' => $parent?->id, 'name' => $name, 'sort_order' => 0]);
        $this->tree = null;

        return $folder;
    }

    /**
     * The top-level folder with this name; it is made when it does not exist yet.
     */
    public function root(string $name): MediaFolder
    {
        return MediaFolder::query()->where('name', $name)->whereNull('parent_id')->first() ?? $this->create($name, null);
    }

    public function renameAndMove(MediaFolder $folder, string $name, ?MediaFolder $newParent): void
    {
        DB::transaction(function () use ($folder, $name, $newParent): void {
            $this->rename($folder, $name);
            $this->move($folder->refresh(), $newParent);
        });
    }

    public function rename(MediaFolder $folder, string $name): void
    {
        $name = trim($name);
        $this->assertNameFree($name, $folder->parent_id, $folder->id);
        $folder->forceFill(['name' => $name])->save();
        $this->tree = null;
    }

    public function move(MediaFolder $folder, ?MediaFolder $newParent): void
    {
        DB::transaction(function () use ($folder, $newParent): void {
            if ($newParent instanceof MediaFolder) {
                MediaFolder::query()->whereKey($folder->id)->lockForUpdate()->first();
                $this->assertNotDescendant($folder->id, $newParent->id);
            }

            $this->assertNameFree($folder->name, $newParent?->id, $folder->id);
            $folder->forceFill(['parent_id' => $newParent?->id])->save();
        });
        $this->tree = null;
    }

    /**
     * Only an empty folder goes: a file in the trash still belongs to its folder.
     */
    public function delete(MediaFolder $folder): void
    {
        if (MediaFolder::query()->where('parent_id', $folder->id)->exists() || Media::query()->where('folder_id', $folder->id)->exists()) {
            throw MediaException::folderNotEmpty();
        }

        $folder->delete();
        $this->tree = null;
    }

    /**
     * @return array<int, string> folder id => name with indentation by depth, parents before children
     */
    public function options(): array
    {
        $byParent = MediaFolder::query()->orderBy('sort_order')->orderBy('name')->get()->groupBy(static fn (MediaFolder $folder): string => (string) $folder->parent_id);
        $options = [];
        $walk = static function (string $parent, int $depth) use (&$walk, &$options, $byParent): void {
            foreach ($byParent->get($parent, []) as $folder) {
                $options[$folder->id] = str_repeat(self::INDENT, $depth).$folder->name;
                $walk((string) $folder->id, $depth + 1);
            }
        };
        $walk('', 0);

        return $options;
    }

    /**
     * "Products / Salon" for a folder id; null for a file without folder.
     */
    public function path(?int $folderId): ?string
    {
        $tree = $this->tree();
        $names = [];
        $seen = [];

        while ($folderId !== null && ! isset($seen[$folderId]) && isset($tree[$folderId])) {
            $seen[$folderId] = true;
            array_unshift($names, $tree[$folderId]['name']);
            $folderId = $tree[$folderId]['parent'];
        }

        return $names === [] ? null : implode(' / ', $names);
    }

    /**
     * The folders directly under one place, each with the number of live files in it and below it.
     *
     * @return list<array{id: int, name: string, files: int}>
     */
    public function children(?int $parentId): array
    {
        $counts = Media::query()->whereNotNull('folder_id')->whereNull('trashed_at')->whereNull('archived_at')->toBase()
            ->selectRaw('folder_id, count(*) as files')->groupBy('folder_id')->pluck('files', 'folder_id');
        $folders = MediaFolder::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name']);
        $total = static function (int $id) use (&$total, $folders, $counts): int {
            return (int) $counts->get($id, 0) + (int) $folders->where('parent_id', $id)->sum(static fn (MediaFolder $child): int => $total($child->id));
        };

        return array_values($folders->where('parent_id', $parentId)->map(static fn (MediaFolder $folder): array => ['id' => $folder->id, 'name' => $folder->name, 'files' => $total($folder->id)])->all());
    }

    /**
     * @return array<int, string> folder id => name, from the top-level folder down to this one
     */
    public function ancestors(int $folderId): array
    {
        $tree = $this->tree();
        $names = [];
        $cursor = $folderId;

        while ($cursor !== null && ! array_key_exists($cursor, $names) && isset($tree[$cursor])) {
            $names = [$cursor => $tree[$cursor]['name']] + $names;
            $cursor = $tree[$cursor]['parent'];
        }

        return $names;
    }

    /**
     * @return array<int, array{parent: int|null, name: string}>
     */
    private function tree(): array
    {
        if ($this->tree === null) {
            $this->tree = [];

            foreach (DB::table('media_folders')->get(['id', 'parent_id', 'name']) as $row) {
                $this->tree[(int) $row->id] = ['parent' => $row->parent_id === null ? null : (int) $row->parent_id, 'name' => (string) $row->name];
            }
        }

        return $this->tree;
    }

    private function assertNameFree(string $name, ?int $parentId, ?int $exceptId): void
    {
        $taken = MediaFolder::query()
            ->where('name', $name)
            ->when($parentId === null, static fn ($query) => $query->whereNull('parent_id'), static fn ($query) => $query->where('parent_id', $parentId))
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();

        if ($taken) {
            throw MediaException::folderNameTaken();
        }
    }

    private function assertNotDescendant(int $folderId, int $candidateParentId): void
    {
        $cursor = $candidateParentId;
        $seen = [];

        while ($cursor !== null && ! isset($seen[$cursor])) {
            if ($cursor === $folderId) {
                throw MediaException::folderCycle();
            }

            $seen[$cursor] = true;
            $cursor = MediaFolder::query()->whereKey($cursor)->value('parent_id');
        }
    }
}
