<?php

declare(strict_types=1);

namespace App\Filament\Resources\PrivacyRequests;

use App\Models\PrivacyRequest;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The request text and its timeline, shown before staff complete or reject a request. The person's words and contact
 * address are personal data (`view_personal_data`); closing a request clears them, so a closed request shows the note only.
 */
final class PrivacyRequestInfolist
{
    public static function configure(Schema $schema): Schema
    {
        $mayReadPersonalData = static fn (): bool => (bool) Auth::user()?->can('view_personal_data');

        return $schema->columns(1)->components([
            Section::make(__('privacy_detail.request'))->columns(3)->schema([
                TextEntry::make('public_id')->label(__('privacy_admin.number'))->copyable(),
                TextEntry::make('kind')->label(__('privacy_admin.kind'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('privacy_admin.kinds.'.$state)),
                TextEntry::make('status')->label(__('privacy_admin.status'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('privacy_admin.statuses.'.$state)),
                TextEntry::make('due_date')->label(__('privacy_admin.due'))->date(),
                TextEntry::make('contact_email')->label(__('privacy_admin.contact'))->placeholder('—')->visible($mayReadPersonalData),
                // Helps staff verify a guest: whether this address ever placed an order (KVG-18).
                TextEntry::make('order_email_match')->label(__('privacy_admin.order_email_match'))->visible(static fn (PrivacyRequest $record): bool => $record->contact_email !== null && $mayReadPersonalData())
                    ->state(static fn (PrivacyRequest $record): string => (string) __(DB::table('order_contacts')->where('email_key', $record->contact_email)->exists() ? 'privacy_admin.order_email_yes' : 'privacy_admin.order_email_no')),
                TextEntry::make('previous_requests')->label(__('privacy_admin.previous'))->listWithLineBreaks()->placeholder('—')->columnSpanFull()
                    ->state(static fn (PrivacyRequest $record): array => PrivacyRequest::query()->where('subject_key', $record->subject_key)->where('id', '!=', $record->id)->orderByDesc('id')->limit(20)->get()
                        ->mapWithKeys(static fn (PrivacyRequest $previous): array => [$previous->public_id => $previous->public_id])->keys()->all())
                    ->formatStateUsing(static function (string $state): string {
                        $previous = PrivacyRequest::query()->where('public_id', $state)->first();

                        return $previous instanceof PrivacyRequest ? implode(' · ', [$state, (string) __('privacy_admin.kinds.'.$previous->kind), (string) __('privacy_admin.statuses.'.$previous->status)]) : $state;
                    })
                    ->url(static function (PrivacyRequest $record, ?string $state): ?string {
                        $previous = $state === null ? null : PrivacyRequest::query()->where('public_id', $state)->first();

                        return $previous instanceof PrivacyRequest ? PrivacyRequestResource::getUrl('view', ['record' => $previous]) : null;
                    }),
                TextEntry::make('description')->label(__('privacy_detail.description'))->placeholder(__('privacy_detail.description_cleared'))->columnSpanFull()->visible($mayReadPersonalData),
            ]),
            Section::make(__('privacy_detail.timeline'))->columns(3)->schema([
                TextEntry::make('created_at')->label(__('privacy_detail.received_at'))->dateTime(),
                TextEntry::make('verified_at')->label(__('privacy_detail.verified_at'))->dateTime()->placeholder('—'),
                TextEntry::make('completed_at')->label(__('privacy_detail.completed_at'))->dateTime()->placeholder('—'),
                TextEntry::make('handled_by')->label(__('privacy_detail.handled_by'))->placeholder('—')
                    ->state(static fn (PrivacyRequest $record): ?string => $record->handled_by_user_id === null ? null : DB::table('users')->where('id', $record->handled_by_user_id)->value('name')),
                TextEntry::make('export_prepared_at')->label(__('privacy_detail.export_prepared_at'))->dateTime()->placeholder('—'),
                TextEntry::make('responded_at')->label(__('privacy_detail.responded_at'))->dateTime()->placeholder('—'),
                TextEntry::make('response_channel')->label(__('privacy_admin.channel'))->placeholder('—')->formatStateUsing(static fn (string $state): string => (string) __('privacy_admin.channels.'.$state)),
                TextEntry::make('note')->label(__('privacy_detail.note'))->placeholder('—')->columnSpanFull(),
                TextEntry::make('response_text')->label(__('privacy_admin.response'))->placeholder('—')->columnSpanFull()->visible($mayReadPersonalData),
            ]),
        ]);
    }
}
