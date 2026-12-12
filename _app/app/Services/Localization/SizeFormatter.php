<?php

declare(strict_types=1);

namespace App\Services\Localization;

use App\Services\Catalog\DimensionParser;
use Illuminate\Support\HtmlString;

/**
 * Single place that turns stored millimetres (and opening-hour pairs) into reader-facing text. Joiners and units come from
 * `lang/{locale}/size_format.php`, the decimal mark from the reader's language.
 */
final readonly class SizeFormatter
{
    public function __construct(private DimensionParser $dimensions, private MoneyFormatter $numbers) {}

    /**
     * One length in centimetres, e.g. "120,5 cm".
     */
    public function centimetres(int $millimetres, string $locale): string
    {
        return (string) __('size_format.centimetres', ['value' => $this->number($millimetres, $locale)], $locale);
    }

    /**
     * Width and height in centimetres, e.g. "120,5 × 180 cm".
     */
    public function centimetreSize(int $widthMm, int $heightMm, string $locale): string
    {
        return (string) __('size_format.centimetre_size', ['width' => $this->number($widthMm, $locale), 'height' => $this->number($heightMm, $locale)], $locale);
    }

    /**
     * Width and height each named, for a place with room to say which is which, e.g. "Genişlik: 120,5 cm | Yükseklik: 180 cm"; the two
     * names are set in bold, so the result is markup that is escaped here and may be printed as it is.
     */
    public function labelledCentimetreSize(int $widthMm, int $heightMm, string $locale): HtmlString
    {
        $text = (string) __('size_format.labelled_centimetre_size', [
            'width_label' => '<strong>'.e(__('size_format.width_label', [], $locale)).'</strong>',
            'height_label' => '<strong>'.e(__('size_format.height_label', [], $locale)).'</strong>',
            'width' => e($this->number($widthMm, $locale)),
            'height' => e($this->number($heightMm, $locale)),
        ], $locale);

        return new HtmlString($text);
    }

    /**
     * Width and height on a customer document: centimetres with exactly one decimal, so every sheet reads alike ("120,0 × 145,0 cm", DOK-15).
     */
    public function documentSize(int $widthMm, int $heightMm, string $locale): string
    {
        return (string) __('size_format.centimetre_size', ['width' => $this->oneDecimal($widthMm, $locale), 'height' => $this->oneDecimal($heightMm, $locale)], $locale);
    }

    /**
     * The room or window name the shopper gave on the product page, its label in bold: markup that is escaped here and may be printed as it is.
     */
    public function labelledRoom(string $room, string $locale): HtmlString
    {
        return new HtmlString('<strong>'.e(__('size_format.room_label', [], $locale)).'</strong> '.e($room));
    }

    private function oneDecimal(int $millimetres, string $locale): string
    {
        $separator = $this->numbers->decimalSeparator($locale);

        return intdiv($millimetres, 10).$separator.($millimetres % 10);
    }

    public function centimetreRange(int $minMm, int $maxMm, string $locale): string
    {
        return (string) __('size_format.centimetre_range', ['min' => $this->number($minMm, $locale), 'max' => $this->number($maxMm, $locale)], $locale);
    }

    /**
     * Width and height as stored, for production-facing documents, e.g. "1205 × 1800 mm".
     */
    public function millimetreSize(int $widthMm, int $heightMm, string $locale): string
    {
        return (string) __('size_format.millimetre_size', ['width' => $widthMm, 'height' => $heightMm], $locale);
    }

    /**
     * Two already formatted parts joined the way a size is written.
     */
    public function join(string $width, string $height, string $locale): string
    {
        return (string) __('size_format.joiner', ['width' => $width, 'height' => $height], $locale);
    }

    public function timeRange(string $open, string $close, string $locale): string
    {
        return (string) __('size_format.time_range', ['open' => $open, 'close' => $close], $locale);
    }

    private function number(int $millimetres, string $locale): string
    {
        $text = $this->dimensions->toCentimetreText(abs($millimetres), $this->numbers->decimalSeparator($locale));

        return $millimetres < 0 ? '-'.$text : $text;
    }
}
