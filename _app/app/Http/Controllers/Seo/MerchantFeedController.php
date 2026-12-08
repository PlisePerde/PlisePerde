<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Merchant\FileFeedDriver;
use App\Services\Merchant\MerchantFeeds;
use App\Settings\IntegrationSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the finished feed file to Merchant Center's scheduled fetch (§3.1). Off, unconfigured or not yet generated feeds
 * are 404; an optional HTTP Basic login protects the file (GMC-19). Only the whole file written last is ever served (GMC-17).
 */
final readonly class MerchantFeedController
{
    public function __construct(private MerchantFeeds $feeds, private FileFeedDriver $files, private IntegrationSettings $integrations) {}

    public function __invoke(Request $request, string $key): Response
    {
        $feed = $this->feeds->definitions()[$key] ?? null;
        abort_if($feed === null || ! $this->feeds->isEnabled() || $this->feeds->skipReason($feed) !== null, 404);

        $auth = $this->integrations->merchant_feed_basic_auth;
        $username = (string) ($auth['username'] ?? '');

        if ($username !== '' && ! $this->authorized($request, $username, (string) ($auth['password'] ?? ''))) {
            return response('', 401, ['WWW-Authenticate' => 'Basic realm="feed", charset="UTF-8"']);
        }

        $contents = $this->files->contents($key);
        abort_if($contents === null, 404);

        $response = response($contents, 200, ['Content-Type' => 'text/tab-separated-values; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
        $modified = $this->files->modifiedAt($key);

        if ($modified instanceof CarbonImmutable) {
            $response->setLastModified($modified);
        }

        return $response;
    }

    private function authorized(Request $request, string $username, string $password): bool
    {
        return hash_equals($username, (string) $request->getUser()) && hash_equals($password, (string) $request->getPassword());
    }
}
