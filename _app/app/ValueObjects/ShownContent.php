<?php

declare(strict_types=1);

namespace App\ValueObjects;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The content a controller is drawing together with its addresses by language, left on the request so the language switch reads
 * neither of them a second time.
 */
final readonly class ShownContent
{
    public const string REQUEST_ATTRIBUTE = 'store.shown_content';

    /**
     * @param  Collection<string, string>  $slugs  language code => slug
     */
    public function __construct(public Model $content, public Collection $slugs) {}
}
