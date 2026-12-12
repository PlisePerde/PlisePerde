<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Two folders with one parent never share a name, root folders included: a unique key over a nullable `parent_id` lets any number
 * of root folders repeat a name (contract.md §5), so the key reads the parent as 0 when there is none. Both engines support an
 * index over an expression.
 */
return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('media_folders')->selectRaw('coalesce(parent_id, 0) as parent_key, name')->groupByRaw('coalesce(parent_id, 0), name')->havingRaw('count(*) > 1')->getCountForPagination();

        if ($duplicates > 0) {
            throw new RuntimeException("{$duplicates} folder names repeat under one parent. Rename them in the media library, then migrate again.");
        }

        $expression = in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) ? '(COALESCE(parent_id, 0)), name' : 'COALESCE(parent_id, 0), name';
        DB::statement("CREATE UNIQUE INDEX uq_media_folders_sibling_name ON media_folders ({$expression})");
    }

    public function down(): void
    {
        DB::statement(in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) ? 'DROP INDEX uq_media_folders_sibling_name ON media_folders' : 'DROP INDEX uq_media_folders_sibling_name');
    }
};
