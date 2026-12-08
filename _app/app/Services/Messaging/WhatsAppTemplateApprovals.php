<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Data\Messaging\WhatsAppTemplateStatus;
use App\Exceptions\Messaging\WhatsAppConfigurationException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;

/**
 * Meta's approval of every WhatsApp template in every language (BLD-08, BLD-09). A template is sendable only while its row for
 * that language says `approved`; a language Meta has not reported yet is not approved.
 */
final readonly class WhatsAppTemplateApprovals
{
    public function __construct(private WhatsAppProviders $providers) {}

    public function isApproved(string $templateKey, string $locale): bool
    {
        return DB::table('whatsapp_template_approvals')->where('template_key', $templateKey)->where('locale', $locale)->where('status', 'approved')->exists();
    }

    /**
     * Takes over the state of every template the provider knows.
     *
     * @return int how many template-language pairs were stored
     *
     * @throws WhatsAppConfigurationException when the account details are not set
     * @throws RequestException when the provider refuses the list
     */
    public function sync(): int
    {
        $provider = $this->providers->active() ?? throw new \RuntimeException('The WhatsApp channel is switched off.');

        return $this->apply($provider->templates());
    }

    /**
     * @param  list<WhatsAppTemplateStatus>  $templates
     */
    public function apply(array $templates): int
    {
        $locales = array_flip(config()->array('whatsapp.languages'));
        $stored = 0;

        foreach ($templates as $template) {
            $locale = $locales[$template->providerLanguage] ?? null;

            if ($locale === null) {
                continue;
            }

            DB::table('whatsapp_template_approvals')->upsert(
                [['template_key' => $template->name, 'locale' => $locale, 'status' => $template->status, 'rejection_reason' => $template->reason, 'synced_at' => now(), 'created_at' => now(), 'updated_at' => now()]],
                ['template_key', 'locale'],
                ['status', 'rejection_reason', 'synced_at', 'updated_at'],
            );
            $stored++;
        }

        return $stored;
    }
}
