<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Contracts\CustomerInbox;
use App\Contracts\OutboxHandler;
use App\Data\Notifications\CustomerNotice;
use App\Enums\StaffRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Outbox\HandledEvents;
use App\Services\Routing\CustomerPanelPaths;
use Illuminate\Support\Facades\DB;

/**
 * Tells every member in their notification list that a legal text they agreed to has a new version (LEG-03-0123). Each
 * member is told once per event, so a retry after a partial run continues where it stopped.
 */
final readonly class LegalVersionPublishedHandler implements OutboxHandler
{
    private const int CHUNK = 500;

    public function __construct(private CustomerInbox $inbox, private HandledEvents $handled) {}

    public function handle(string $eventId, array $payload): void
    {
        $code = (string) ($payload['document_code'] ?? '');
        $main = app(CustomerPanelPaths::class)->defaultLocale();

        if ((string) config('legal.pages.'.$code.'.'.$main) === '' || ! in_array($code, config()->array('legal.member_notice_documents'), true)) {
            return;
        }

        // The text may be published in some languages only; a member of another one is pointed to the main language's page.
        $published = app(LegalPages::class)->publishedLocales($code);
        $notices = [];

        User::query()->where('status', UserStatus::Active->value)->whereNull('anonymized_at')
            ->whereNotIn('id', DB::table('model_has_roles')->where('model_type', (new User)->getMorphClass())->whereIn('role_id', DB::table('roles')->whereIn('name', StaffRole::names())->select('id'))->select('model_id'))
            ->chunkById(self::CHUNK, function ($members) use ($eventId, $code, $main, $published, &$notices): void {
                foreach ($members as $member) {
                    $marker = 'legal-notice:'.$eventId.':'.$member->id;

                    if (! $this->handled->claim($marker)) {
                        continue;
                    }

                    try {
                        $language = app(CustomerPanelPaths::class)->memberLocale($member->preferred_locale);
                        $this->inbox->deliver($member, $notices[$language] ??= $this->notice($code, $language, isset($published[$language]) ? $language : $main));
                    } catch (\Throwable $exception) {
                        $this->handled->release($marker);

                        throw $exception;
                    }
                }
            });
    }

    /**
     * The words in the member's language, the address of the text in the language it is published in.
     */
    private function notice(string $code, string $language, string $pageLanguage): CustomerNotice
    {
        $path = ($pageLanguage === app(CustomerPanelPaths::class)->defaultLocale() ? '/' : '/'.$pageLanguage.'/').config()->string('legal.pages.'.$code.'.'.$pageLanguage).'/';

        return new CustomerNotice((string) __('mail.legal_update.heading.'.$code, [], $language), url($path), (string) __('mail.legal_update.action', [], $language));
    }
}
