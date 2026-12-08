<?php

declare(strict_types=1);

namespace App\Data\Returns;

/**
 * What a customer sends from either return form (account page or order page).
 */
final readonly class ReturnSubmission
{
    /**
     * @param  array<int, int>  $quantities  order_item_id => pieces, only lines with at least one piece
     * @param  array<int, array{width_mm: int, height_mm: int}>  $measurements  order_item_id => measured size
     * @param  list<string>  $photos  temporary paths on the private disk
     */
    public function __construct(public string $reason, public array $quantities, public string $description, public array $photos, public ?string $contactChannel = null, public array $measurements = []) {}

    /**
     * Reads the raw fields of a form: empty and zero quantities are dropped, sizes need both numbers.
     *
     * @param  array<int|string, mixed>  $quantities
     * @param  array<int|string, mixed>  $widths
     * @param  array<int|string, mixed>  $heights
     * @param  list<string>  $photos
     */
    public static function fromInput(string $reason, array $quantities, string $description, array $photos, ?string $contactChannel = null, array $widths = [], array $heights = []): self
    {
        $picked = [];
        $sizes = [];

        foreach ($quantities as $itemId => $quantity) {
            if ((int) $quantity > 0) {
                $picked[(int) $itemId] = (int) $quantity;

                if ((int) ($widths[$itemId] ?? 0) > 0 && (int) ($heights[$itemId] ?? 0) > 0) {
                    $sizes[(int) $itemId] = ['width_mm' => (int) $widths[$itemId], 'height_mm' => (int) $heights[$itemId]];
                }
            }
        }

        return new self($reason, $picked, $description, $photos, $contactChannel, $sizes);
    }
}
