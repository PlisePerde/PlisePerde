<?php

declare(strict_types=1);

namespace App\Services\Store;

use Illuminate\Container\Attributes\Scoped;

/**
 * The inline SVG of a Heroicon as the storefront prints it. A page prints about a hundred icons and most of them are the same few, so
 * each drawing is put together once per request.
 */
#[Scoped]
final class IconDrawing
{
    /** What the drawing file repeats and inline SVG does not need; the round line ends of every path are set once in app-feel.css. */
    private const array SURPLUS = [' xmlns="http://www.w3.org/2000/svg"', ' aria-hidden="true" data-slot="icon"', ' stroke-linecap="round" stroke-linejoin="round"'];

    /** @var array<string, string> */
    private array $drawn = [];

    /**
     * @param  array<string, mixed>  $attributes  everything but the class
     */
    public function outline(string $name, string $class, array $attributes): string
    {
        return $this->drawn[$name.'|'.$class.'|'.serialize($attributes)] ??= str_replace(self::SURPLUS, '', svg('heroicon-o-'.$name, $class, $attributes)->toHtml());
    }
}
