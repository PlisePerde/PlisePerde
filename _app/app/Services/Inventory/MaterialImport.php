<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\MaterialKind;
use App\Enums\MaterialUnit;
use App\Models\Material;
use App\Services\Catalog\SkuNormalizer;
use App\Services\Imports\SheetFile;
use App\Services\Localization\MinorUnits;
use App\Services\Localization\TurkishText;
use Illuminate\Support\Facades\DB;

/**
 * Materials from a file and back (AQ-04): `code`, `name`, `kind`, `unit`, `waste_percent`. A known code changes its name and
 * waste; its unit never changes. Costs and stock are not read or written. One bad line and nothing is saved.
 */
final readonly class MaterialImport
{
    public const array COLUMNS = ['code', 'name', 'kind', 'unit', 'waste_percent'];

    /** One hundred percent in basis points. */
    private const int WHOLE_BP = 10000;

    private const string PERCENT = '/^\d{1,3}(?:[.,]\d{1,2})?$/D';

    public function __construct(private SheetFile $file, private TurkishText $text) {}

    /**
     * The readable header of every column, keyed by the machine name the import reads (TD-184).
     *
     * @return array<string, string>
     */
    public static function headerLabels(): array
    {
        return array_map(static fn (string $column): string => (string) __('admin_export.sheet_headers.materials.'.$column), array_combine(self::COLUMNS, self::COLUMNS));
    }

    /**
     * @return array{rows: array<int, array{values: array{code_key: string, name: string, kind: string, unit: string, default_waste_bp: int}, existing: Material|null}>, new: int, changed: int, same: int, errors: list<array{line: int, code: string}>}
     */
    public function read(string $path, string $extension): array
    {
        $sheet = $this->file->read($path, $extension, self::COLUMNS, self::headerLabels());
        $result = ['rows' => [], 'new' => 0, 'changed' => 0, 'same' => 0, 'errors' => $sheet['error'] === null ? [] : [['line' => 1, 'code' => $sheet['error']]]];
        $seen = [];
        $known = Material::query()->get()->keyBy(static fn (Material $material): string => SkuNormalizer::fold((string) $material->getAttribute('code_key')));

        foreach ($sheet['rows'] as $line => $row) {
            $kind = $this->kindOf($row['kind']);
            // Codes are upper case ASCII (SkuNormalizer); a file written in lower case still finds the material it names.
            $code = SkuNormalizer::fold($row['code']);
            $existing = $known->get($code);
            $waste = preg_match(self::PERCENT, $row['waste_percent'] === '' ? '0' : $row['waste_percent']) === 1 ? MinorUnits::parse($row['waste_percent'] === '' ? '0' : $row['waste_percent']) : null;
            $problem = match (true) {
                preg_match(SkuNormalizer::PATTERN, $code) !== 1 || strlen($code) > 64 => 'value_key',
                isset($seen[$code]) => 'twice',
                trim($row['name']) === '' || mb_strlen($row['name']) > 255 => 'name',
                ! $kind instanceof MaterialKind => 'kind',
                MaterialUnit::tryFrom($row['unit']) === null => 'unit',
                $existing instanceof Material && $existing->unit->value !== $row['unit'] => 'unit_fixed',
                $waste === null || $waste > self::WHOLE_BP => 'waste',
                default => null,
            };
            $seen[$code] = true;

            if ($problem !== null) {
                $result['errors'][] = ['line' => $line, 'code' => $problem];

                continue;
            }

            $values = ['code_key' => $code, 'name' => trim($row['name']), 'kind' => $kind->value, 'unit' => $row['unit'], 'default_waste_bp' => $waste];
            $result['rows'][$line] = ['values' => $values, 'existing' => $existing];
            $result[match (true) {
                ! $existing instanceof Material => 'new',
                $existing->getAttribute('name') === $values['name'] && (int) $existing->getAttribute('default_waste_bp') === $waste => 'same',
                default => 'changed',
            }]++;
        }

        return $result;
    }

    /**
     * The kind a cell names: the readable label the export writes or the stored value, in any letter case.
     */
    private function kindOf(string $cell): ?MaterialKind
    {
        $wanted = $this->text->lower(trim($cell));

        foreach (MaterialKind::cases() as $kind) {
            if ($wanted === $kind->value || $wanted === $this->text->lower($kind->getLabel())) {
                return $kind;
            }
        }

        return null;
    }

    /**
     * @return array{written: int, errors: list<array{line: int, code: string}>}
     */
    public function apply(string $path, string $extension): array
    {
        return DB::transaction(function () use ($path, $extension): array {
            $read = $this->read($path, $extension);

            if ($read['errors'] !== []) {
                return ['written' => 0, 'errors' => $read['errors']];
            }

            $written = 0;

            foreach ($read['rows'] as ['values' => $values, 'existing' => $existing]) {
                if ($existing instanceof Material) {
                    $existing->fill(['name' => $values['name'], 'default_waste_bp' => $values['default_waste_bp']]);
                    $written += $existing->isDirty() && $existing->save() ? 1 : 0;

                    continue;
                }

                Material::query()->create(['code_key' => $values['code_key'], 'name' => $values['name'], 'kind' => $values['kind'], 'unit' => $values['unit'], 'default_waste_bp' => $values['default_waste_bp'], 'is_active' => true]);
                $written++;
            }

            return ['written' => $written, 'errors' => []];
        });
    }

    /**
     * Every material in the columns the import reads, so the file can be edited and read back. No cost is written.
     *
     * @return list<list<string>>
     */
    public function exportRows(): array
    {
        return array_values(Material::query()->orderBy('code_key')->get()->map(static fn (Material $material): array => [
            (string) $material->getAttribute('code_key'), (string) $material->getAttribute('name'), MaterialKind::tryFrom((string) $material->getRawOriginal('kind'))?->getLabel() ?? (string) $material->getRawOriginal('kind'), $material->unit->value, str_replace('.', ',', MinorUnits::format((int) $material->getAttribute('default_waste_bp'))),
        ])->all());
    }
}
