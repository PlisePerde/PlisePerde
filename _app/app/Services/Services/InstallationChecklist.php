<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\ChecklistStage;
use App\Models\Appointment;
use App\Services\Localization\Locales;
use Illuminate\Support\Facades\DB;

/**
 * The checklist of a visit (HZM-39): active items marked for the visit's kind that apply to every product or to a product type
 * on the order, shown in the worker's language with the shop's default language as the fallback. An item with no kinds belongs
 * to installation visits only (AO-01).
 */
final readonly class InstallationChecklist
{
    /** The visit kinds that use a checklist; measuring has its own screen. */
    public const array VISIT_KINDS = ['installation', 'survey', 'service_visit'];

    private const string DEFAULT_KIND = 'installation';

    public function __construct(private Locales $locales) {}

    /**
     * @return list<array{id: int, label: string, mandatory: bool, stage: string, help: string|null}>
     */
    public function for(Appointment $appointment, string $locale): array
    {
        $types = $appointment->order_id === null ? [] : DB::table('order_items')->join('products', 'products.id', '=', 'order_items.product_id')->where('order_items.order_id', $appointment->order_id)->distinct()->pluck('products.type')->all();

        return $this->forTypes($types, $locale, (string) $appointment->kind);
    }

    /**
     * The items a visit for these product types gets; the panel preview asks here too, so both always agree (AO-04).
     *
     * @param  array<array-key, mixed>  $types
     * @return list<array{id: int, label: string, mandatory: bool, stage: string, help: string|null}>
     */
    public function forTypes(array $types, string $locale, string $visitKind = self::DEFAULT_KIND): array
    {
        $items = DB::table('installation_checklist_items')->where('is_active', true)
            ->where(static fn ($query) => $query->whereNull('product_type_key')->orWhereIn('product_type_key', array_map(static fn (mixed $type): string => $type instanceof \BackedEnum ? (string) $type->value : (string) $type, $types)))
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(static fn (object $item): bool => in_array($visitKind, self::kindsOf($item->visit_kinds), true))->values();
        $fallback = $this->locales->default()->code;
        $labels = DB::table('installation_checklist_item_translations')->whereIn('item_id', $items->pluck('id'))->whereIn('locale', [$locale, $fallback])->get()->groupBy('item_id');
        $result = [];

        foreach ($items as $item) {
            $rows = $labels->get($item->id, collect());
            $wording = $rows->firstWhere('locale', $locale) ?? $rows->firstWhere('locale', $fallback);

            if ($wording !== null) {
                $result[] = ['id' => (int) $item->id, 'label' => (string) $wording->label, 'mandatory' => (bool) $item->is_mandatory, 'stage' => (string) $item->stage, 'help' => $wording->help_text === null ? null : (string) $wording->help_text];
            }
        }

        // Before the work, the work, the handover; inside a stage the order staff gave the items.
        $order = array_flip(array_column(ChecklistStage::cases(), 'value'));
        usort($result, static fn (array $a, array $b): int => $order[$a['stage']] <=> $order[$b['stage']]);

        return $result;
    }

    /**
     * @return list<string>
     */
    public static function kindsOf(mixed $stored): array
    {
        $kinds = is_string($stored) ? json_decode($stored, true) : $stored;

        return is_array($kinds) && $kinds !== [] ? array_values(array_map(strval(...), $kinds)) : [self::DEFAULT_KIND];
    }

    /**
     * @return array<string, string> kind => name
     */
    public static function kindOptions(): array
    {
        return array_combine(self::VISIT_KINDS, array_map(static fn (string $kind): string => (string) __('order_ops.visit_kinds.'.$kind), self::VISIT_KINDS));
    }
}
