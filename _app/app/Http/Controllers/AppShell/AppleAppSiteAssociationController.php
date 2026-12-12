<?php

declare(strict_types=1);

namespace App\Http\Controllers\AppShell;

use App\Settings\MessagingSettings;
use Illuminate\Http\JsonResponse;

/**
 * `/.well-known/apple-app-site-association` (ADR-0799): tells iOS that links of this site may open in the store app. The app
 * identifier is the Apple team and the bundle from the push settings, so no identifier is written in the code; 404 while either is empty.
 */
final readonly class AppleAppSiteAssociationController
{
    public function __invoke(MessagingSettings $settings): JsonResponse
    {
        $team = trim((string) $settings->apns_team_id);
        $bundle = trim((string) $settings->apns_bundle_id);

        abort_if($team === '' || $bundle === '', 404);

        return response()->json([
            'applinks' => [
                'details' => [['appIDs' => [$team.'.'.$bundle], 'components' => [['/' => '/*']]]],
            ],
        ], 200, [], JSON_UNESCAPED_SLASHES);
    }
}
