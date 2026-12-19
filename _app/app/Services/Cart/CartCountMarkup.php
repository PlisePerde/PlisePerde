<?php

declare(strict_types=1);

namespace App\Services\Cart;

use Illuminate\Http\Request;

/**
 * The number of pieces in the cart as the page shell prints it: the badges of the phone bars, the header icon and their accessible
 * names. It is the only thing of a cart that stands on an ordinary page, so while a page is drawn for the guest page cache a marker is
 * printed in its place and every visitor gets their own number when the copy is served (ONB-06, ADR-0857). The accessible name of a
 * cart link starts with its label in every language (`storefront_states.cart_tab`), so only what follows the label is a marker.
 */
final readonly class CartCountMarkup
{
    /** The request attribute that asks for markers; only the page cache sets it, and it always fills them again. */
    public const string MARKERS_ATTRIBUTE = 'cart_count_markers';

    private const string MARKER_START = '%%cart-count';

    private const string NUMBER = '%%cart-count%%';

    private const string HIDDEN = '%%cart-count-hidden%%';

    private const string NAME_TAIL = '%%cart-count-name%%';

    private const string HEADER_NAME = '%%cart-count-header%%';

    public function __construct(private Request $request) {}

    public function number(int $count): string
    {
        return $this->marks() ? self::NUMBER : (string) $count;
    }

    /** The `hidden` attribute of a badge without anything to count. */
    public function hidden(int $count): string
    {
        return $this->marks() ? self::HIDDEN : $this->hiddenFor($count);
    }

    /** The accessible name of a cart link: its label, and the count once there is one. */
    public function linkName(string $label, int $count): string
    {
        return $label.($this->marks() ? self::NAME_TAIL : $this->nameTailFor($count));
    }

    public function headerName(int $count): string
    {
        return $this->marks() ? self::HEADER_NAME : $this->headerNameFor($count);
    }

    /** The finished page of a visitor with this many pieces in the cart. */
    public function fill(string $html, int $count): string
    {
        return strtr($html, [
            self::NUMBER => (string) $count,
            self::HIDDEN => $this->hiddenFor($count),
            self::NAME_TAIL => e($this->nameTailFor($count)),
            self::HEADER_NAME => e($this->headerNameFor($count)),
        ]);
    }

    public function isMarked(string $html): bool
    {
        return str_contains($html, self::MARKER_START);
    }

    private function marks(): bool
    {
        return $this->request->attributes->getBoolean(self::MARKERS_ATTRIBUTE);
    }

    private function hiddenFor(int $count): string
    {
        return $count === 0 ? 'hidden' : '';
    }

    private function nameTailFor(int $count): string
    {
        return $count === 0 ? '' : (string) __('storefront_states.cart_tab', ['label' => '', 'count' => $count]);
    }

    private function headerNameFor(int $count): string
    {
        return trans_choice('store.cart_with_count', $count, ['count' => $count]);
    }
}
