<?php

declare(strict_types=1);

namespace App\Filament\Resources\LegalDocuments\Actions;

use App\Models\LegalDocumentVersion;
use App\Services\Content\RichText;
use App\Services\Legal\TextLineDiff;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Reading a version of a legal text whatever its state, and comparing it line by line with another version of the same
 * language, so a published or reviewed wording can be checked without turning it into a draft (YSL-11). Read only.
 */
final class LegalTextActions
{
    /** The text is shown as plain text, one paragraph per line (the HTML of a rich-text body is reduced to its text), never rendered as markup. */
    public static function view(): Action
    {
        return Action::make('viewText')->label(__('admin.legal.view_text'))->icon(Heroicon::OutlinedEye)->color('gray')
            ->modalSubmitAction(false)->modalCancelActionLabel(__('admin.legal.close'))
            ->modalHeading(static fn (LegalDocumentVersion $record): string => self::title($record))
            ->schema([
                TextEntry::make('body')->hiddenLabel()->state(static fn (LegalDocumentVersion $record): array => explode("\n", RichText::plain($record->body)))->listWithLineBreaks(),
            ]);
    }

    public static function compare(): Action
    {
        return Action::make('compareText')->label(__('admin.legal.compare'))->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
            ->visible(static fn (LegalDocumentVersion $record): bool => self::others($record) !== [])
            ->modalSubmitAction(false)->modalCancelActionLabel(__('admin.legal.close'))
            ->modalHeading(static fn (LegalDocumentVersion $record): string => self::title($record))
            ->fillForm(static fn (LegalDocumentVersion $record): array => ['with' => array_key_first(self::others($record))])
            ->schema([
                Select::make('with')->label(__('admin.legal.compare_with'))->required()->selectablePlaceholder(false)->live()
                    ->options(static fn (LegalDocumentVersion $record): array => self::others($record)),
                Group::make(static fn (Get $get, LegalDocumentVersion $record): array => self::rows($record, (int) $get('with'))),
            ]);
    }

    /**
     * The other versions of the same document and language, the nearest older one first.
     *
     * @return array<int, string>
     */
    private static function others(LegalDocumentVersion $record): array
    {
        return LegalDocumentVersion::query()->where('legal_document_id', $record->legal_document_id)->where('locale', $record->locale)->whereKeyNot($record->getKey())
            ->orderByRaw('case when version_no < ? then 0 else 1 end', [$record->version_no])->orderByDesc('version_no')->get(['id', 'version_no', 'status'])
            ->mapWithKeys(static fn (LegalDocumentVersion $other): array => [$other->id => 'v'.$other->version_no.' · '.__('admin.legal.statuses.'.$other->status)])->all();
    }

    /**
     * Lines from the chosen version to this one. The choice is looked up inside the same document and language, so a tampered id shows nothing.
     *
     * @return list<Text>
     */
    private static function rows(LegalDocumentVersion $record, int $otherId): array
    {
        $other = array_key_exists($otherId, self::others($record)) ? LegalDocumentVersion::query()->find($otherId) : null;

        if (! $other instanceof LegalDocumentVersion) {
            return [];
        }

        return array_map(static fn (array $row): Text => Text::make(match ($row['type']) {
            TextLineDiff::ADDED => '+ ',
            TextLineDiff::REMOVED => '− ',
            default => '  ',
        }.$row['text'])->color(match ($row['type']) {
            TextLineDiff::ADDED => 'success',
            TextLineDiff::REMOVED => 'danger',
            default => 'gray',
        }), TextLineDiff::compare(RichText::plain($other->body), RichText::plain($record->body)));
    }

    private static function title(LegalDocumentVersion $record): string
    {
        return $record->locale.' · v'.$record->version_no;
    }
}
