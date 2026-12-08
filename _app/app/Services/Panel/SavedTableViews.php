<?php

declare(strict_types=1);

namespace App\Services\Panel;

use Illuminate\Support\Facades\DB;

/**
 * The saved list views of one staff member. Every read and write is narrowed to the owner, so an id from the browser can
 * never reach another person's view.
 */
final readonly class SavedTableViews
{
    private const int QUERY_LENGTH = 2000;

    private const int MAX_PER_SCREEN = 20;

    /** The address parameters a view keeps; anything else the browser holds is left out. */
    private const array PARAMETERS = ['tab', 'filters', 'search', 'sort'];

    /**
     * @return array<int, string> id => name
     */
    public function names(int $userId, string $screen): array
    {
        return DB::table('saved_table_views')->where('user_id', $userId)->where('screen', $screen)->orderBy('name')->pluck('name', 'id')->all();
    }

    /**
     * Saving under a name that exists replaces it.
     *
     * @param  array<string, mixed>  $state  address parameter => value
     * @return bool false when there is nothing to keep, it is too long, or the person already keeps the most views allowed
     */
    public function save(int $userId, string $screen, string $name, array $state): bool
    {
        $query = http_build_query(array_filter(array_intersect_key($state, array_flip(self::PARAMETERS)), static fn (mixed $value): bool => ! in_array($value, [null, '', []], true)));
        $name = trim($name);
        $key = ['user_id' => $userId, 'screen' => $screen, 'name' => $name];
        $isNew = ! DB::table('saved_table_views')->where($key)->exists();

        if ($name === '' || $query === '' || strlen($query) > self::QUERY_LENGTH || ($isNew && count($this->names($userId, $screen)) >= self::MAX_PER_SCREEN)) {
            return false;
        }

        DB::table('saved_table_views')->updateOrInsert($key, ['query_string' => $query, 'updated_at' => now()] + ($isNew ? ['created_at' => now()] : []));

        return true;
    }

    /**
     * @return array<array-key, mixed>|null the address parameters, null when the view is not this person's
     */
    public function parameters(int $userId, string $screen, int $id): ?array
    {
        $query = DB::table('saved_table_views')->where('user_id', $userId)->where('screen', $screen)->where('id', $id)->value('query_string');

        if (! is_string($query)) {
            return null;
        }

        parse_str($query, $parameters);

        return array_intersect_key($parameters, array_flip(self::PARAMETERS));
    }

    public function delete(int $userId, string $screen, int $id): bool
    {
        return DB::table('saved_table_views')->where('user_id', $userId)->where('screen', $screen)->where('id', $id)->delete() === 1;
    }
}
