<?php

declare(strict_types=1);

namespace App\Services\Returns;

use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/**
 * The evidence photos of one return (IAD-17: private disk, never a public address). They show the customer's home, so seeing
 * one needs the return view permission and view_personal_data. Only files of the return's own folder are ever served.
 */
final class ReturnPhotoShelf
{
    public const string ROUTE = 'filament.admin.returns.photo';

    private const string FOLDER = 'returns/';

    public function mayView(?User $actor, ReturnRequest $return): bool
    {
        return $actor instanceof User && $actor->can('view', $return) && $actor->can('view_personal_data');
    }

    /**
     * @return list<string> paths on the private disk
     */
    public function paths(ReturnRequest $return): array
    {
        return array_values(Storage::disk('local')->files(self::FOLDER.$return->public_id));
    }

    /**
     * Short-lived signed addresses of the thumbnails; none for a viewer who may not see them.
     *
     * @return list<string>
     */
    public function addresses(?User $actor, ReturnRequest $return): array
    {
        if (! $this->mayView($actor, $return)) {
            return [];
        }

        $until = now()->addMinutes(config()->integer('panel_limits.returns.photo_url_minutes'));

        return array_map(static fn (int $index): string => URL::temporarySignedRoute(self::ROUTE, $until, ['publicId' => $return->public_id, 'n' => $index]), array_keys($this->paths($return)));
    }
}
