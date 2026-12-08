<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The one place for the layout rules of panel forms and record screens (ADR-0331, panel-form-layout blueprint): fields sit in titled
 * cards with at most two columns (three for the switch card), and a rich record has a wide main column beside a narrow one.
 */
final class FormLayout
{
    private const array TWO_COLUMNS = ['default' => 1, 'md' => 2];

    private const array THREE_COLUMNS = ['default' => 1, 'md' => 3];

    /**
     * One column of cards.
     *
     * @param  array<int, Component>  $cards
     */
    public static function single(Schema $schema, array $cards): Schema
    {
        return $schema->columns(1)->components($cards);
    }

    /**
     * A main column of two thirds beside a column of one third; both stack on a narrow window.
     *
     * @param  array<int, Component>  $main
     * @param  array<int, Component>  $aside
     */
    public static function split(Schema $schema, array $main, array $aside): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Group::make($main)->columnSpan(['lg' => 2]),
            Group::make($aside)->columnSpan(['lg' => 1]),
        ]);
    }

    /**
     * A card of the main column or of a one-column screen.
     *
     * @param  array<int, Component>  $fields
     */
    public static function card(string|Htmlable $heading, array $fields): Section
    {
        return Section::make($heading)->schema($fields)->columns(self::TWO_COLUMNS)->columnSpanFull();
    }

    /**
     * A card of the narrow column: one field per row.
     *
     * @param  array<int, Component>  $fields
     */
    public static function aside(string|Htmlable $heading, array $fields): Section
    {
        return Section::make($heading)->schema($fields)->columns(1);
    }

    /**
     * The switches of a wide card, side by side.
     *
     * @param  array<int, Component>  $switches
     */
    public static function switches(string|Htmlable $heading, array $switches): Section
    {
        return Section::make($heading)->schema($switches)->columns(self::THREE_COLUMNS)->columnSpanFull();
    }
}
