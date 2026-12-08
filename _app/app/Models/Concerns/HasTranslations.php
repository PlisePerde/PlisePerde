<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Services\Localization\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Single access point for the {entity}_translations pattern: one row per (parent_id, locale) (ADR-0008).
 * A missing translation returns null; whether a fallback language applies is decided elsewhere (Q-100, PM-13).
 *
 * @template TTranslation of Model
 */
trait HasTranslations
{
    /**
     * @return class-string<TTranslation>
     */
    abstract protected function translationModel(): string;

    /**
     * @return HasMany<TTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany($this->translationModel(), $this->getForeignKey());
    }

    /**
     * Eager loads the translation of one language only: a list in one language costs one extra query and carries no other
     * language (DIL-10). The loaded relation answers for that language alone.
     *
     * @param  Builder<Model>  $query
     */
    public function scopeWithTranslationIn(Builder $query, string $locale): void
    {
        $query->with(['translations' => static function (Relation $translations) use ($locale): void {
            $translations->getBaseQuery()->where('locale', $locale);
        }]);
    }

    /**
     * @return TTranslation|null
     */
    public function translation(string $locale): ?Model
    {
        /** @var TTranslation|null $found */
        $found = $this->translations->firstWhere('locale', $locale);

        return $found;
    }

    public function hasTranslation(string $locale): bool
    {
        return $this->translation($locale) instanceof Model;
    }

    /**
     * Whether visitors may see the record in this language (DIL-08): it is translated and the translation is not held back.
     * A translation table without the switch is published as soon as it exists.
     */
    public function isPublishedIn(string $locale): bool
    {
        $translation = $this->translation($locale);

        return $translation instanceof Model && (! array_key_exists('is_ready', $translation->getAttributes()) || (bool) $translation->getAttribute('is_ready'));
    }

    public function translated(string $field, string $locale): mixed
    {
        return $this->translation($locale)?->getAttribute($field);
    }

    /**
     * The text in the language, else the text in the shop's default language, else null: a value nobody translated yet reads in the
     * main language instead of showing its internal code (TD-042). Needs the default language's row in the loaded relation.
     */
    public function translatedOrDefault(string $field, string $locale): mixed
    {
        $text = $this->translated($field, $locale);

        if (is_string($text) && trim($text) !== '') {
            return $text;
        }

        return $this->translated($field, app(Locales::class)->default()->code);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return TTranslation
     */
    public function setTranslation(string $locale, array $attributes): Model
    {
        /** @var TTranslation $translation */
        $translation = $this->translations->firstWhere('locale', $locale) ?? $this->translations()->make();
        $translation->setAttribute('locale', $locale);

        foreach ($attributes as $field => $value) {
            $translation->setAttribute($field, $value);
        }

        $translation->save();

        $this->unsetRelation('translations');

        return $translation;
    }

    public function removeTranslation(string $locale): void
    {
        $this->translations()->where('locale', $locale)->delete();
        $this->unsetRelation('translations');
    }
}
