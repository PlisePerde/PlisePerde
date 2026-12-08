<?php

declare(strict_types=1);

namespace App\Filament\RichContent;

use App\Contracts\ContentDocumentKeeper;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichBlocks;
use App\Services\Content\RichText;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Tiptap\Core\Extension;
use Tiptap\Editor;

/**
 * The bridge between the stored block list and the single editor of the panel (ADR-0763). Storage keeps the blocks of
 * PageBlocks, so every reader of the shop stays as it is: the editor shows headings, text, lists and tables as ordinary text
 * and every block with fields of its own as an inserted box, and what is saved is split back into the same block types.
 */
final class EditorDocument implements ContentDocumentKeeper
{
    /** Block types the editor holds as one inserted box with its own fields; a table only when it has a caption. */
    public const array BOXES = ['faq', 'table', 'image', 'image_text', 'contact', 'video', 'download'];

    private const int MAX_ITEM = 500;

    private const int MAX_HEADING = 255;

    private ?Editor $editor = null;

    /**
     * @param  array<int|string, mixed>  $blocks  stored blocks, or the {type, data} rows of a form
     */
    public function toHtml(array $blocks): string
    {
        $html = '';

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = (string) ($block['type'] ?? '');
            $data = is_array($block['data'] ?? null) ? $block['data'] : $block;
            unset($data['type']);

            $html .= match ($type) {
                'heading' => $this->heading($data),
                'paragraph' => RichText::clean(is_string($data['text'] ?? null) ? $data['text'] : null),
                'list' => $this->list($data),
                'table' => $this->table($data),
                default => in_array($type, self::BOXES, true) ? $this->box($type, $data) : '',
            };
        }

        return $html;
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return array<string, mixed> the blocks as the document the editor holds
     */
    public function toDocument(array $blocks): array
    {
        return (array) json_decode(json_encode($this->editor()->setContent($this->toHtml($blocks))->getDocument(), JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<string, mixed>  $document  a TipTap document
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function toBlocks(array $document): array
    {
        $document = (array) json_decode(json_encode($document, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR);
        $blocks = [];
        $text = [];

        foreach ((array) ($document['content'] ?? []) as $node) {
            // A box dropped inside a list, a quote or a table cell cannot be stored there; it moves below its container.
            $nested = [];
            $node = ($node['type'] ?? null) === 'customBlock' ? $node : $this->withoutBoxes((array) $node, $nested);
            $own = match ($node['type'] ?? null) {
                'customBlock' => $this->boxBlock($node),
                'heading' => $this->headingBlock($node),
                'bulletList', 'orderedList' => $this->listBlock($node),
                'table' => $this->tableBlock($node),
                default => null,
            };

            if ($own !== null) {
                $blocks = [...$blocks, ...$this->textBlock($text), $own];
                $text = [];
            } elseif (! $this->isBlank($node)) {
                $text[] = $node;
            }

            foreach ($nested as $box) {
                $own = $this->boxBlock($box);

                if ($own !== null) {
                    $blocks = [...$blocks, ...$this->textBlock($text), $own];
                    $text = [];
                }
            }
        }

        return [...$blocks, ...$this->textBlock($text)];
    }

    /**
     * The running text collected so far as one block, or nothing when it holds no words.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function textBlock(array $nodes): array
    {
        $html = $nodes === [] ? '' : $this->editor()->setContent(['type' => 'doc', 'content' => $nodes])->getHTML();

        return RichText::store($html) === null ? [] : [['type' => 'paragraph', 'data' => ['text' => $html]]];
    }

    /**
     * The text to store: the previous one, byte for byte, while the editor would show both the same. Opening a record and
     * saving it therefore changes nothing, however its text was split into blocks before.
     *
     * @param  array{v: int, blocks: list<array<string, mixed>>}  $document
     */
    public function keepUnchanged(?string $previous, array $document): string
    {
        $stored = $previous === null ? null : json_decode($previous, true);

        return is_array($stored) && is_array($stored['blocks'] ?? null) && $this->canonical($stored['blocks']) === $this->canonical($document['blocks'])
            ? (string) $previous
            : json_encode($document, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     */
    private function canonical(array $blocks): string
    {
        $html = $this->toHtml(PageBlocks::document($blocks)['blocks']);

        return $html === '' ? '' : $this->editor()->setContent($html)->getHTML();
    }

    private function editor(): Editor
    {
        if ($this->editor instanceof Editor) {
            return $this->editor;
        }

        $configuration = RichContentRenderer::make()->getTipTapPhpConfiguration();
        $configuration['extensions'] = array_values(array_filter($configuration['extensions'], static fn (Extension $extension): bool => ! in_array($extension::$name, ['renderedCustomBlock', 'rawHtmlMergeTag'], true)));

        return $this->editor = new Editor($configuration);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function heading(array $data): string
    {
        $text = is_string($data['text'] ?? null) ? trim($data['text']) : '';
        $level = (int) ($data['level'] ?? 2) === 3 ? 3 : 2;

        return $text === '' ? '' : "<h{$level}>".e($text)."</h{$level}>";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function list(array $data): string
    {
        $items = array_map(static fn (mixed $item): string => trim((string) (is_array($item) ? ($item['text'] ?? '') : $item)), array_values((array) ($data['items'] ?? [])));
        $items = array_filter($items, static fn (string $item): bool => $item !== '');
        $tag = ($data['ordered'] ?? false) ? 'ol' : 'ul';

        return $items === [] ? '' : "<{$tag}>".implode('', array_map(static fn (string $item): string => '<li><p>'.e($item).'</p></li>', $items))."</{$tag}>";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function table(array $data): string
    {
        $table = RichBlocks::table($data);

        if ($table === null || isset($table['caption'])) {
            return $this->box('table', $data);
        }

        $row = static fn (array $cells, string $tag): string => '<tr>'.implode('', array_map(static fn (string $cell): string => "<{$tag}><p>".e($cell)."</p></{$tag}>", $cells)).'</tr>';

        return '<table><tbody>'.$row($table['columns'], 'th').implode('', array_map(static fn (array $cells): string => $row($cells, 'td'), $table['rows'])).'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function box(string $type, array $data): string
    {
        // The table box edits its cells as lines of text.
        if ($type === 'table' && is_array($data['columns'] ?? null)) {
            $data['columns'] = implode("\n", $data['columns']);
            $data['rows'] = array_map(static fn (mixed $row): array => ['cells' => is_array($row) ? implode("\n", array_key_exists('cells', $row) ? (array) $row['cells'] : $row) : (string) $row], array_values((array) ($data['rows'] ?? [])));
        }

        return '<div data-type="customBlock" data-id="'.$type.'" data-config="'.e(json_encode((object) $data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)).'"></div>';
    }

    /**
     * @param  array<mixed>  $node
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function boxBlock(array $node): ?array
    {
        $type = (string) ($node['attrs']['id'] ?? '');

        return in_array($type, self::BOXES, true) ? ['type' => $type, 'data' => (array) ($node['attrs']['config'] ?? [])] : null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array{type: string, data: array<string, mixed>}|null a heading with formatting stays part of the text
     */
    private function headingBlock(array $node): ?array
    {
        $level = (int) ($node['attrs']['level'] ?? 0);
        $text = $this->plainText($node);

        return in_array($level, [2, 3], true) && $text !== null && trim($text) !== '' && mb_strlen($text) <= self::MAX_HEADING && ! str_contains($text, '<')
            ? ['type' => 'heading', 'data' => ['level' => $level, 'text' => trim($text)]]
            : null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array{type: string, data: array<string, mixed>}|null a list with formatting or levels stays part of the text
     */
    private function listBlock(array $node): ?array
    {
        if ((int) ($node['attrs']['start'] ?? 1) !== 1) {
            return null;
        }

        $items = [];

        foreach ((array) ($node['content'] ?? []) as $item) {
            $text = $this->onlyParagraph((array) $item);

            if ($text === null || $text === '' || mb_strlen($text) > self::MAX_ITEM) {
                return null;
            }

            $items[] = $text;
        }

        return $items === [] ? null : ['type' => 'list', 'data' => ['ordered' => $node['type'] === 'orderedList', 'items' => $items]];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array{type: string, data: array<string, mixed>}|null a table with formatting, merged cells or no heading row stays part of the text
     */
    private function tableBlock(array $node): ?array
    {
        $rows = [];

        foreach (array_values((array) ($node['content'] ?? [])) as $index => $row) {
            $cells = [];

            foreach ((array) ($row['content'] ?? []) as $cell) {
                $text = $this->onlyParagraph((array) $cell);
                $expected = $index === 0 ? 'tableHeader' : 'tableCell';

                if ($text === null || ($cell['type'] ?? null) !== $expected || (int) ($cell['attrs']['colspan'] ?? 1) !== 1 || (int) ($cell['attrs']['rowspan'] ?? 1) !== 1 || mb_strlen($text) > 300 || str_contains($text, '<') || ($index === 0 && $text === '')) {
                    return null;
                }

                $cells[] = $text;
            }

            $rows[] = $cells;
        }

        $columns = array_shift($rows) ?? [];
        $width = count($columns);

        if ($width < 2 || $width > RichBlocks::MAX_COLUMNS || $rows === [] || count($rows) > RichBlocks::MAX_ROWS) {
            return null;
        }

        foreach ($rows as $cells) {
            if (count($cells) !== $width || array_filter($cells) === []) {
                return null;
            }
        }

        return ['type' => 'table', 'data' => ['columns' => $columns, 'rows' => $rows]];
    }

    /**
     * The unformatted text of a node that holds exactly one paragraph (a list item, a table cell), otherwise null.
     *
     * @param  array<string, mixed>  $node
     */
    private function onlyParagraph(array $node): ?string
    {
        $children = array_values((array) ($node['content'] ?? []));

        if (count($children) !== 1 || ($children[0]['type'] ?? null) !== 'paragraph') {
            return null;
        }

        $text = $this->plainText((array) $children[0]);

        return $text === null ? null : trim($text);
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function plainText(array $node): ?string
    {
        $text = '';

        foreach ((array) ($node['content'] ?? []) as $child) {
            if (($child['type'] ?? null) !== 'text' || ($child['marks'] ?? []) !== []) {
                return null;
            }

            $text .= (string) ($child['text'] ?? '');
        }

        return $text;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private function isBlank(array $node): bool
    {
        return ($node['type'] ?? null) === 'paragraph' && ($node['content'] ?? []) === [];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<array<mixed>>  $found
     *
     * @param-out list<array<mixed>> $found
     *
     * @return array<string, mixed>
     */
    private function withoutBoxes(array $node, array &$found): array
    {
        if (! is_array($node['content'] ?? null)) {
            return $node;
        }

        $children = [];

        foreach ($node['content'] as $child) {
            if (($child['type'] ?? null) === 'customBlock') {
                $found[] = (array) $child;

                continue;
            }

            $children[] = $this->withoutBoxes((array) $child, $found);
        }

        $node['content'] = $children;

        return $node;
    }
}
