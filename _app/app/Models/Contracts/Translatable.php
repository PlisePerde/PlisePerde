<?php

declare(strict_types=1);

namespace App\Models\Contracts;

use Illuminate\Database\Eloquent\Model;

/**
 * A record whose texts live in a {entity}_translations table (implemented by HasTranslations).
 */
interface Translatable
{
    public function hasTranslation(string $locale): bool;

    public function translated(string $field, string $locale): mixed;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function setTranslation(string $locale, array $attributes): Model;

    public function removeTranslation(string $locale): void;
}
