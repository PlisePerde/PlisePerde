<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Media\MediaFolderMover;
use Illuminate\Database\Migrations\Migration;

/**
 * Library files, option swatches, drawings and scenes and banners still sat in uuid folders (`/media/54ef0b5d-…/plise-perde.webp`;
 * owner's Screaming Frog note, 15.12.2026: "no such folder names, keep nothing lost"). Each moves with its versions into its
 * readable folder (`/media/library/plise-perde.webp`, ADR-0812); the old address answers 301. Uuid folders no record uses go to the
 * private archive (`storage/app/private/media-archive/`). Copies are checked before an old file goes, so a stopped run loses
 * nothing and the next one finishes the work.
 */
return new class extends Migration
{
    public function up(): void
    {
        $mover = app(MediaFolderMover::class);

        if ($mover->moveAll() > 0) {
            app(CacheVersions::class)->bumpContentAfterCommit();
        }

        $mover->archiveLeftovers(config()->string('media-library.disk_name'));
    }

    public function down(): void
    {
        // The uuid layout is retired; the files stay in their readable folders.
    }
};
