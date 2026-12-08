<?php

declare(strict_types=1);

namespace App\Http\Controllers\Workshop;

use App\Contracts\AdminLinks;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Identity\AuthGuards;
use App\Services\Production\WorkshopJobLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opens a scanned job in the staff panel. Everybody who may not open that job gets the same 404, signed in or not and whether the
 * job exists or not, so a lost sheet tells a stranger nothing, not even where the panel is. The panel page checks the second
 * factor and the permission again.
 */
final class JobLinkController
{
    public function __invoke(Request $request, AdminLinks $links, WorkshopJobLink $jobs, string $publicId): RedirectResponse
    {
        $user = $request->user(AuthGuards::STAFF);
        abort_unless($user instanceof User, 404);

        $job = $jobs->jobFor($publicId);
        abort_unless($job instanceof ProductionJob && $links->mayOpenProductionJob($user, $job), 404);

        return redirect()->to($links->productionJob($job));
    }
}
