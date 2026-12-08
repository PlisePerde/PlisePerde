<?php

declare(strict_types=1);

namespace App\Services\Service;

use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * The files a customer sent with a service request. They show the inside of a home, so seeing one needs the right to work on
 * the request and view_personal_data; every address is signed and short-lived.
 */
final class ServicePhotoShelf
{
    public const string ROUTE = 'filament.admin.service.photo';

    public function mayView(?User $actor, ServiceRequest $request): bool
    {
        return $actor instanceof User && $actor->can('update', $request) && $actor->can('view_personal_data');
    }

    /**
     * @return list<array{path: string, mime_type: string}>
     */
    public function files(ServiceRequest $request): array
    {
        return array_values(DB::table('service_request_files')->where('service_request_id', $request->id)->orderBy('id')->get(['path', 'mime_type'])
            ->map(static fn (object $file): array => ['path' => (string) $file->path, 'mime_type' => (string) $file->mime_type])->all());
    }

    /**
     * @return list<array{url: string, image: bool}> nothing for a viewer who may not see them
     */
    public function addresses(?User $actor, ServiceRequest $request): array
    {
        if (! $this->mayView($actor, $request)) {
            return [];
        }

        $until = now()->addMinutes(config()->integer('panel_limits.service.photo_url_minutes'));

        return array_map(fn (int $index, array $file): array => [
            'url' => URL::temporarySignedRoute(self::ROUTE, $until, ['publicId' => $request->public_id, 'n' => $index]),
            'image' => str_starts_with($file['mime_type'], 'image/'),
        ], array_keys($this->files($request)), $this->files($request));
    }
}
