<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Models\User;
use App\Services\Routing\ContentUrl;
use App\Services\Security\RequestDigest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * Acceptance of the membership agreement at registration (YSL-17, YSL-18). The text a person accepts is the published version
 * of their language at that moment; without a published version nothing is asked and nothing is stored.
 */
final class MembershipAcceptances
{
    public const string DOCUMENT = 'terms_of_use';

    /**
     * The id of the published membership agreement in this language, or null when there is none.
     */
    public function currentVersionId(string $locale): ?int
    {
        $id = DB::table('legal_document_versions as v')->join('legal_documents as d', 'd.id', '=', 'v.legal_document_id')
            ->where('d.code_key', self::DOCUMENT)->where('v.locale', $locale)->where('v.status', 'published')->value('v.id');

        return $id === null ? null : (int) $id;
    }

    /**
     * The label of the agreement box with a link to the page, or null when no text is published in this language.
     */
    public function consentLabel(string $locale): ?HtmlString
    {
        if ($this->currentVersionId($locale) === null) {
            return null;
        }

        $slug = config()->string('legal.pages.'.self::DOCUMENT.'.'.$locale, '');
        $name = e((string) __('store.legal.documents.'.self::DOCUMENT, [], $locale));
        $label = $slug === '' ? $name : '<a href="'.e(app(ContentUrl::class)->path($slug, $locale)).'" target="_blank" rel="noopener" class="underline">'.$name.'</a>';

        return new HtmlString((string) __('membership_terms.accept', ['name' => $label], $locale));
    }

    public function record(User $user, int $versionId, ?string $ip, ?string $userAgent): void
    {
        $digest = app(RequestDigest::class);

        DB::table('user_legal_acceptances')->insertOrIgnore([
            'user_id' => $user->id,
            'legal_document_version_id' => $versionId,
            'accepted_at' => now(),
            'accepted_ip_hash' => $digest->ip($ip),
            'accepted_user_agent_hash' => $digest->userAgent($userAgent),
        ]);
    }
}
