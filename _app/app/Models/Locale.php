<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\LocaleObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $language_tag
 * @property string $name
 * @property string $direction `ltr` or `rtl`
 * @property bool $is_default
 * @property string|null $default_key
 * @property bool $is_active
 * @property int $sort_order
 */
#[ObservedBy(LocaleObserver::class)]
#[Fillable(['code', 'language_tag', 'name', 'direction', 'is_default', 'default_key', 'is_active', 'sort_order'])]
final class Locale extends Model
{
    /** @var array<string, mixed> */
    #[\Override]
    protected $attributes = ['direction' => 'ltr'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Panel addresses name a language by its code, never by the internal id (url-rules.md).
     */
    #[\Override]
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Open Graph locale derived from the language tag: "tr-TR" becomes "tr_TR".
     */
    public function ogLocale(): string
    {
        return str_replace('-', '_', $this->language_tag);
    }
}
