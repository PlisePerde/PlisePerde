<?php

declare(strict_types=1);

use App\Services\Database\SocialPictureUsageBackfill;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SocialPictureUsageBackfill::run();
    }

    /**
     * Forward only: the rows describe real use of a file and cannot be told apart from the ones the panel wrote afterwards.
     */
    public function down(): void {}
};
