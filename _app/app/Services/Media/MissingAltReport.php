<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Contracts\StaffInbox;
use App\Data\Notifications\StaffNotice;
use App\Data\Notifications\StaffNoticeLevel;
use App\Enums\StaffRole;
use App\Models\Media;
use App\Models\User;
use App\Services\Localization\Locales;
use Throwable;

/**
 * The scheduled "missing alt text" report (SCN-14): live pictures without a main-language alt text are counted and everyone who
 * may edit the library is told how many there are; the library list shows the same flag per file.
 */
final readonly class MissingAltReport
{
    private const int CHUNK = 500;

    public function __construct(private Locales $locales, private StaffInbox $inbox) {}

    public function count(): int
    {
        $default = $this->locales->default()->code;
        $missing = 0;

        Media::query()->notTrashed()->whereNull('archived_at')->where('mime_type', 'like', 'image/%')
            ->chunkById(self::CHUNK, static function ($files) use (&$missing, $default): void {
                $missing += $files->filter(static fn (Media $media): bool => $media->localizedText('alt', $default) === null)->count();
            });

        return $missing;
    }

    /**
     * @return int how many pictures have no alt text
     */
    public function notifyEditors(): int
    {
        $missing = $this->count();

        if ($missing === 0) {
            return 0;
        }

        $text = trans_choice('media_alt_report.notice', $missing, ['count' => $missing], config()->string('app.locale'));

        foreach (User::query()->whereHas('roles', static fn ($roles) => $roles->whereIn('name', StaffRole::names()))->get() as $user) {
            if (! $user->can('Update:Media')) {
                continue;
            }

            try {
                $this->inbox->deliver($user, new StaffNotice($text, StaffNoticeLevel::Warning));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $missing;
    }
}
