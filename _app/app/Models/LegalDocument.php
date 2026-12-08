<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * A kind of legal text (docs/08-legal/legal-pages.md): its versions per language carry the wording. Addressed by its stable code.
 *
 * @property int $id
 * @property string $code_key
 * @property bool $requires_order_acceptance
 */
#[Fillable(['code_key', 'requires_order_acceptance'])]
final class LegalDocument extends Model
{
    protected function casts(): array
    {
        return ['requires_order_acceptance' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'code_key';
    }

    /**
     * Admin addresses carry hyphens only (URL-26), so the stable code `distance_sales_contract` appears as `distance-sales-contract`.
     */
    public function getRouteKey(): string
    {
        return str_replace('_', '-', $this->code_key);
    }

    /**
     * @param  Builder<static>|Relation<*, *, *>|EloquentBuilder  $query
     * @return Builder<static>|Relation<*, *, *>|EloquentBuilder
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $value = str_replace('-', '_', (string) $value);

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    /**
     * @return HasMany<LegalDocumentVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(LegalDocumentVersion::class)->orderBy('locale')->orderByDesc('version_no');
    }
}
