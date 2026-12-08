<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\PromotionDraft;
use App\Enums\PromotionKind;
use App\Exceptions\Promotions\PromotionConflictException;
use App\Models\Promotion;
use App\Models\PromotionCode;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * The one writer of a coupon or campaign from the panel: the row (through the model, so listing caches are orphaned), its titles,
 * its amounts per currency, a coupon's first code and the audit record, in one transaction. An update is optimistically locked on
 * `promotions.version`, so two editors cannot silently overwrite each other (spec 036).
 */
final readonly class PromotionWriter
{
    public function __construct(private PromotionTitles $titles, private PromotionAmounts $amounts, private Locales $locales, private AuditLogger $audit) {}

    public function create(PromotionKind $kind, PromotionDraft $draft, ?Authenticatable $actor, ?string $code = null): Promotion
    {
        return DB::transaction(function () use ($kind, $draft, $actor, $code): Promotion {
            $promotion = new Promotion($this->attributes($draft) + ['kind' => $kind->value]);
            $promotion->save();

            if ($code !== null) {
                PromotionCode::query()->create(['promotion_id' => $promotion->id, 'code_key' => CouponCodeNormalizer::normalize($code)]);
            }

            $this->writeParts($promotion, $draft);
            $this->audit($promotion, 'created', $actor);

            return $promotion;
        });
    }

    /**
     * @throws PromotionConflictException when the stored version is not the one the editor opened
     */
    public function update(Promotion $promotion, PromotionDraft $draft, int $expectedVersion, ?Authenticatable $actor): Promotion
    {
        return DB::transaction(function () use ($promotion, $draft, $expectedVersion, $actor): Promotion {
            $current = Promotion::query()->lockForUpdate()->findOrFail($promotion->id);

            if ($current->version !== $expectedVersion) {
                throw PromotionConflictException::stale();
            }

            $current->forceFill(['version' => $current->version + 1])->fill($this->attributes($draft))->save();
            $promotion->setRawAttributes($current->getAttributes(), true);
            $this->writeParts($promotion, $draft);
            $this->audit($promotion, 'updated', $actor);

            return $promotion;
        });
    }

    /**
     * The row keeps the title of the shop's default language as its name in lists.
     *
     * @return array<string, mixed>
     */
    private function attributes(PromotionDraft $draft): array
    {
        $name = trim((string) ($draft->titles[$this->locales->default()->code] ?? ''));

        return $draft->attributes + ($name === '' ? [] : ['title' => $name]);
    }

    private function writeParts(Promotion $promotion, PromotionDraft $draft): void
    {
        $this->titles->save($promotion->id, $draft->titles);
        $this->amounts->replace($promotion->id, $draft->amounts);
    }

    private function audit(Promotion $promotion, string $event, ?Authenticatable $actor): void
    {
        $label = $promotion->kind === PromotionKind::Code->value ? 'Coupon' : 'Campaign';
        $this->audit->record('promotion', $event, $label.' '.$event, ['status' => $promotion->status, 'discount_type' => $promotion->discount_type], $promotion, $actor);
    }
}
