<?php

declare(strict_types=1);

namespace App\Http\Controllers\Store;

use App\Models\User;
use App\Services\Privacy\ExportLifetime;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads one of the signed-in member's own export files (MUS-83). The folder is the member's public id, so another member's
 * file cannot be named; the file name is checked against the strict pattern we write.
 */
final readonly class PersonalDataDownloadController
{
    public function __construct(private ExportLifetime $lifetime) {}

    public function __invoke(string $token): StreamedResponse
    {
        $name = substr($token, 0, (int) strrpos($token, '-'));
        $format = substr($token, (int) strrpos($token, '-') + 1);

        $user = Auth::user();
        abort_unless($user instanceof User && $user->status !== User::STATUS_ANONYMIZED, 404);
        abort_unless(in_array($format, ['json', 'pdf'], true) && preg_match('/^\d{14}-[a-z0-9]{6}$/', $name) === 1, 404);

        $path = config()->string('privacy.export_directory').'/'.$user->public_id.'/'.$name.'.'.$format;
        $disk = Storage::disk(config()->string('privacy.export_disk'));
        // The link dies with the file's lifetime even before the hourly purge has removed the file (KVG-21).
        abort_unless($disk->exists($path) && $disk->lastModified($path) >= now()->subHours($this->lifetime->hours())->getTimestamp(), 404);

        return $disk->download($path, 'personal-data-'.$name.'.'.$format, ['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store']);
    }
}
