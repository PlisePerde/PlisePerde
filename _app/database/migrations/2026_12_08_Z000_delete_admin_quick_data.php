<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data step of the staff quick order removal (ADR-0712), run before the schema step `2026_12_08_Z001_drop_admin_quick_channel.php`:
 * eligibility rows naming the `admin_quick` channel are removed, and the permission rows of the screen and of the hand-typed
 * discount are deleted together with every grant of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('promotion_eligibilities')->where('channel_key', 'admin_quick')->delete();

        $ids = DB::table('permissions')->where('name', 'like', '%:QuickOrder')->orWhere('name', 'give_manual_discount')->pluck('id')->all();

        if ($ids !== []) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }
    }

    /** Forward only: the removed rows and permissions are not restored. */
    public function down(): void {}
};
