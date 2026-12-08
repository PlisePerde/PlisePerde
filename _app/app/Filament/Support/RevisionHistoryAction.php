<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\Page;
use App\Models\Post;
use App\Services\Content\Revisions\ContentRevisions;
use App\Services\Content\Revisions\RevisionComparison;
use App\Services\Legal\TextLineDiff;
use App\Services\Localization\ShopClock;
use App\Services\Localization\TurkishText;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * The saved versions of a page, post or the home page (BN-02, BU-03, BV-03): choosing one shows what differs from the content
 * now; confirming brings that version back. Who may open it and restore is decided by the screen.
 */
final class RevisionHistoryAction
{
    /**
     * @param  Closure(): (Page|Post|null)  $record
     * @param  Closure(): array{v: int, translations: array<string, array<string, mixed>>}  $current  the content to compare with
     * @param  Closure(string): void  $restore
     * @param  Closure(): bool  $allowed
     */
    public static function make(Closure $record, Closure $current, Closure $restore, Closure $allowed, string $help): Action
    {
        return Action::make('revisions')
            ->label(__('content_followups.revisions.title'))->icon(Heroicon::OutlinedClock)->color('gray')
            ->authorize($allowed)
            ->visible(static fn (): bool => self::history($record) !== [])
            ->slideOver()
            ->modalDescription(__($help, ['kept' => config()->integer('panel_limits.content.revisions_kept')]))
            ->modalSubmitActionLabel(__('content_followups.revisions.restore'))
            ->fillForm(static fn (): array => ['revision' => array_key_first(self::options($record))])
            ->schema([
                Select::make('revision')->label(__('content_followups.revisions.version'))->required()->selectablePlaceholder(false)->live()->native(false)
                    ->options(static fn (): array => self::options($record)),
                Group::make(static fn (Get $get): array => self::changes($record, $current, (string) $get('revision'))),
            ])
            ->action(static function (array $data) use ($allowed, $restore): void {
                abort_unless($allowed(), 403);
                $restore((string) $data['revision']);
            });
    }

    /**
     * @param  Closure(): (Page|Post|null)  $record
     * @return list<array{id: string, created_at: string, author: string|null, origin: string, locales: list<string>}>
     */
    private static function history(Closure $record): array
    {
        $found = $record();

        return $found === null ? [] : app(ContentRevisions::class)->history($found);
    }

    /**
     * @param  Closure(): (Page|Post|null)  $record
     * @return array<string, string>
     */
    private static function options(Closure $record): array
    {
        $options = [];

        foreach (self::history($record) as $row) {
            $options[$row['id']] = implode(' · ', array_filter([
                app(ShopClock::class)->panelDateTime($row['created_at']),
                $row['author'] ?? (string) __('content_followups.revisions.unknown_author'),
                (string) __('content_followups.revisions.origins.'.$row['origin']),
                implode(', ', array_map(static fn (string $locale): string => app(TurkishText::class)->upper($locale, 'en'), $row['locales'])),
            ]));
        }

        return $options;
    }

    /**
     * @param  Closure(): (Page|Post|null)  $record
     * @param  Closure(): array{v: int, translations: array<string, array<string, mixed>>}  $current
     * @return list<Text>
     */
    private static function changes(Closure $record, Closure $current, string $revision): array
    {
        $found = $record();
        $version = $found === null || $revision === '' ? null : app(ContentRevisions::class)->document($found, $revision);

        if ($version === null) {
            return [];
        }

        $lines = app(RevisionComparison::class)->lines($version, $current());

        if ($lines === []) {
            return [Text::make(__('content_followups.revisions.same'))];
        }

        return [
            Text::make(__('content_followups.revisions.legend'))->color('gray'),
            ...array_map(static fn (array $line): Text => Text::make(match ($line['type']) {
                TextLineDiff::ADDED => '+ '.$line['text'],
                TextLineDiff::REMOVED => '− '.$line['text'],
                default => $line['text'],
            })->color(match ($line['type']) {
                TextLineDiff::ADDED => 'success',
                TextLineDiff::REMOVED => 'danger',
                default => 'gray',
            }), $lines),
        ];
    }
}
