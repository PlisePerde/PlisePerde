<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Slug;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows the content one slug row points at. The resolver picks the class from `urls.content_types`; loading and business rules
 * belong here, never in the resolver (YON-05).
 */
interface ContentTypePage
{
    public function show(Slug $slug, string $locale, Request $request): View|Response;
}
