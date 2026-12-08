<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permission rows of the removed quote screen (ADR-0713): every `*:Quote` permission is deleted together with every grant of it,
 * so no orphan permission is left in the role screen. Data only; the schema is untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $ids = DB::table('permissions')->where('name', 'like', '%:Quote')->pluck('id')->all();

        if ($ids !== []) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }

    /** Forward only: the removed permissions are not restored. */
    public function down(): void {}
};
