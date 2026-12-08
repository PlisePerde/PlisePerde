<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Models\ContactMessage;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\TeamEventAlerts;
use App\Settings\ContactSettings;

/**
 * The contact inbox: takes what the public form sent, tells the team, and records who dealt with it.
 */
final readonly class ContactDesk
{
    public const int NOTE_LENGTH = 2000;

    public function __construct(private TeamEventAlerts $alerts, private AuditLogger $audit, private ContactSettings $settings, private ContactAcknowledgement $acknowledgement) {}

    /**
     * The topics a visitor may choose in a language, one per line in the setting.
     *
     * @return list<string>
     */
    public function topics(string $locale): array
    {
        $lines = preg_split('/\R/u', (string) ($this->settings->form_topics[$locale] ?? '')) ?: [];

        return array_values(array_filter(array_map(static fn (string $line): string => mb_substr(trim($line), 0, 100), $lines), static fn (string $line): bool => $line !== ''));
    }

    /**
     * @param  array{kind: string, topic: string|null, name: string, email: string|null, phone: string|null, preferred_time: string|null, message: string|null, locale: string}  $data
     */
    public function receive(array $data): ContactMessage
    {
        $message = ContactMessage::query()->create($data + ['status' => ContactMessage::NEW, 'received_at' => now()]);
        $this->alerts->contactReceived($message);
        $this->acknowledgement->send($message);

        return $message;
    }

    public function markDone(ContactMessage $message, ?string $note, User $actor): void
    {
        $note = trim((string) $note);
        $message->update(['status' => ContactMessage::DONE, 'internal_note' => $note === '' ? $message->internal_note : $note, 'handled_by_user_id' => $actor->id, 'handled_at' => now()]);
        $this->audit->record('contact', 'handled', 'Contact message handled', ['message' => $message->public_id], $message, $actor);
    }
}
