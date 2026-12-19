<?php

declare(strict_types=1);

namespace App\Services\Media;

use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Reads a video with ffprobe and takes a cover frame with ffmpeg (spec 110). Both tools are optional: without them the library still
 * keeps the video, and the cover and the length are entered by hand. The paths come from `media-library.ffmpeg_path` / `ffprobe_path`.
 */
final class VideoTools
{
    public function available(): bool
    {
        return is_executable(config()->string('media-library.ffprobe_path')) && is_executable(config()->string('media-library.ffmpeg_path'));
    }

    /**
     * @return array{duration_seconds: int, width: int|null, height: int|null}|null null when the file is no video ffprobe can read
     */
    public function probe(string $path): ?array
    {
        $binary = config()->string('media-library.ffprobe_path');

        if (! is_executable($binary)) {
            return null;
        }

        $process = new Process([$binary, '-v', 'error', '-print_format', 'json', '-show_format', '-show_streams', $path], null, null, null, $this->timeout());

        if ($process->run() !== 0) {
            return null;
        }

        $data = json_decode($process->getOutput(), true);

        if (! is_array($data)) {
            return null;
        }

        $video = null;

        foreach ((array) ($data['streams'] ?? []) as $stream) {
            if (is_array($stream) && ($stream['codec_type'] ?? null) === 'video') {
                $video = $stream;
                break;
            }
        }

        if ($video === null) {
            return null;
        }

        $seconds = (float) ($data['format']['duration'] ?? $video['duration'] ?? 0);

        return [
            'duration_seconds' => max(0, (int) round($seconds)),
            'width' => is_numeric($video['width'] ?? null) ? (int) $video['width'] : null,
            'height' => is_numeric($video['height'] ?? null) ? (int) $video['height'] : null,
        ];
    }

    /**
     * One frame as a JPEG in a temporary file; the caller deletes it. Null when ffmpeg is missing or fails.
     */
    public function frame(string $path, int $durationSeconds): ?string
    {
        $binary = config()->string('media-library.ffmpeg_path');

        if (! is_executable($binary)) {
            return null;
        }

        $second = min(config()->integer('uploads.library_video_poster_second'), max(0, intdiv($durationSeconds, 2)));
        $target = tempnam(sys_get_temp_dir(), 'video-frame-');

        if ($target === false) {
            return null;
        }

        $jpeg = $target.'.jpg';
        rename($target, $jpeg);
        $process = new Process([$binary, '-y', '-v', 'error', '-ss', (string) $second, '-i', $path, '-frames:v', '1', '-vf', 'scale=min(1280\,iw):-2', '-q:v', '3', $jpeg], null, null, null, $this->timeout());

        if ($process->run() !== 0 || ! is_file($jpeg) || filesize($jpeg) === 0) {
            Log::info('The cover frame of a library video could not be taken.', ['error' => mb_substr($process->getErrorOutput(), 0, 300)]);
            @unlink($jpeg);

            return null;
        }

        return $jpeg;
    }

    private function timeout(): float
    {
        return (float) config()->integer('uploads.library_video_tool_timeout');
    }
}
