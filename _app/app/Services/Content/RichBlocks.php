<?php

declare(strict_types=1);

namespace App\Services\Content;

/**
 * The block types that need more than plain text, shared by pages, posts and the home page: a comparison table (ICR-21), a picture
 * from the media library alone or beside a text (ICR-15) and a contact card that is read from the settings when shown (ICR-10).
 */
final class RichBlocks
{
    public const int MAX_COLUMNS = 6;

    public const int MAX_ROWS = 40;

    public const array SIDES = ['left', 'right'];

    private const int MAX_CELL = 300;

    private const int MAX_TITLE = 255;

    public const int MAX_TEXT = 5000;

    /**
     * A table without at least two columns and one row says nothing and is dropped. Cells come as lines of a text field or as a
     * list; every row is cut or padded to the number of columns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function table(array $data): ?array
    {
        $columns = array_slice(self::lines($data['columns'] ?? null), 0, self::MAX_COLUMNS);
        $rows = [];

        foreach (array_values((array) ($data['rows'] ?? [])) as $row) {
            $cells = self::lines(is_array($row) && array_key_exists('cells', $row) ? $row['cells'] : $row, keepEmpty: true);

            if (array_filter($cells) !== [] && count($rows) < self::MAX_ROWS) {
                $rows[] = array_pad(array_slice($cells, 0, count($columns)), count($columns), '');
            }
        }

        if (count($columns) < 2 || $rows === []) {
            return null;
        }

        $caption = self::plain($data['caption'] ?? null, self::MAX_TITLE);

        return ['type' => 'table'] + ($caption === '' ? [] : ['caption' => $caption]) + ['columns' => $columns, 'rows' => $rows];
    }

    /**
     * A picture of the media library standing on its own in a text.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function image(array $data): ?array
    {
        $media = $data['media_id'] ?? null;

        if (! is_numeric($media) || (int) $media < 1) {
            return null;
        }

        $caption = self::plain($data['caption'] ?? null, self::MAX_TITLE);

        return ['type' => 'image', 'media_id' => (int) $media] + ($caption === '' ? [] : ['caption' => $caption]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    public static function imageText(array $data): ?array
    {
        $media = $data['media_id'] ?? null;
        $text = is_string($data['text'] ?? null) ? (string) RichText::store($data['text']) : '';

        if (! is_numeric($media) || (int) $media < 1 || $text === '') {
            return null;
        }

        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);
        $side = in_array($data['side'] ?? null, self::SIDES, true) ? (string) $data['side'] : self::SIDES[0];

        return ['type' => 'image_text'] + ($title === '' ? [] : ['title' => $title]) + ['text' => $text, 'media_id' => (int) $media, 'side' => $side];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function contact(array $data): array
    {
        $title = self::plain($data['title'] ?? null, self::MAX_TITLE);

        return ['type' => 'contact'] + ($title === '' ? [] : ['title' => $title]);
    }

    /**
     * The library files the blocks show, so their use is registered (ICR-46).
     *
     * @param  list<array<string, mixed>>  $blocks
     * @return list<int>
     */
    public static function mediaIds(array $blocks): array
    {
        $ids = [];

        foreach ($blocks as $block) {
            if (in_array($block['type'] ?? null, ['image', 'image_text'], true) && is_int($block['media_id'] ?? null)) {
                $ids[] = $block['media_id'];
            }

            if (($block['type'] ?? null) === HomeSliderBlock::TYPE) {
                array_push($ids, ...HomeSliderBlock::mediaIds($block));
            }

            if (($block['type'] ?? null) === 'tiles') {
                foreach (array_column((array) ($block['items'] ?? []), 'media_id') as $id) {
                    if (is_int($id)) {
                        $ids[] = $id;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return list<string>
     */
    private static function lines(mixed $value, bool $keepEmpty = false): array
    {
        // An empty first cell is an empty first line, so only the line breaks after the last cell are cut where empty cells count.
        $text = is_string($value) && trim($value) !== '' ? ($keepEmpty ? rtrim($value, "\r\n") : trim($value)) : '';
        $parts = is_array($value) ? $value : ($text !== '' ? (array) preg_split('/\R/u', $text) : []);
        $parts = array_map(static fn (mixed $part): string => self::plain($part, self::MAX_CELL), array_values($parts));

        return $keepEmpty ? $parts : array_values(array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    private static function plain(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim(strip_tags($value)), 0, $max) : '';
    }
}
