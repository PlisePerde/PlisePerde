<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Exceptions\Service\ServiceRequestException;
use App\Services\Security\VideoMetadataScrubber;
use App\Settings\ReturnSettings;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Fault videos of a service request (IAD-71). Picture and sound are kept as filmed (no conversion); the descriptive metadata
 * (GPS position, device) is wiped (SEC-51). The file goes on the private disk under a random name; what counts is the content, not the file name the browser sent: only MP4, MOV and WebM pass, and the
 * size follows `returns.max_video_kilobytes` (the configured default while that setting is empty).
 */
final readonly class ServiceVideos
{
    private const string FOLDER = 'service';

    /** Detected content type => file extension. */
    private const array TYPES = ['video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm'];

    public function __construct(private ReturnSettings $settings, private VideoMetadataScrubber $metadata) {}

    public function limitKilobytes(): int
    {
        return $this->settings->max_video_kilobytes ?? config()->integer('uploads.default_max_video_kilobytes');
    }

    /**
     * @param  list<string>  $temporaryPaths  paths on the private disk written by the upload field
     * @return list<string> final paths
     *
     * @throws ServiceRequestException when a file is not a video of an accepted type or is too large; every temporary file is removed either way
     */
    public function store(string $publicId, array $temporaryPaths): array
    {
        $disk = Storage::disk('local');
        $stored = [];

        try {
            foreach ($temporaryPaths as $path) {
                if (! str_starts_with($path, self::FOLDER.'/tmp/') || str_contains($path, '..')) {
                    continue;
                }

                $contents = $disk->get($path) ?? '';

                if (strlen($contents) > $this->limitKilobytes() * 1024) {
                    throw ServiceRequestException::videoTooLarge($this->limitKilobytes());
                }

                $type = (string) new \finfo(FILEINFO_MIME_TYPE)->buffer($contents);

                if (! isset(self::TYPES[$type])) {
                    throw ServiceRequestException::videoInvalid();
                }

                $final = self::FOLDER.'/'.$publicId.'/'.Str::uuid().'.'.self::TYPES[$type];
                $disk->put($final, $this->metadata->scrub($contents));
                $stored[] = $final;
            }
        } catch (Throwable $exception) {
            // A later file was refused: the videos already moved to their final place would be orphans nobody records.
            $disk->delete($stored);

            throw $exception;
        } finally {
            foreach ($temporaryPaths as $path) {
                if (str_starts_with($path, self::FOLDER.'/tmp/') && ! str_contains($path, '..')) {
                    $disk->delete($path);
                }
            }
        }

        return $stored;
    }
}
