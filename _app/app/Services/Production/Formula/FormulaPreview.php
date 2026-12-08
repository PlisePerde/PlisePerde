<?php

declare(strict_types=1);

namespace App\Services\Production\Formula;

use App\Exceptions\Production\FormulaException;

/**
 * What a recipe formula gives for one sample curtain, shown while it is typed. It uses the same evaluator as production,
 * without waste and without the line quantity; a formula that fails says so instead of showing a number.
 */
final readonly class FormulaPreview
{
    public const int SAMPLE_WIDTH_MM = 1200;

    public const int SAMPLE_HEIGHT_MM = 1500;

    private const int AREA_MM2 = self::SAMPLE_WIDTH_MM * self::SAMPLE_HEIGHT_MM;

    public function __construct(private FormulaEvaluator $formulas = new FormulaEvaluator) {}

    /**
     * @return int|null the result rounded up, as a material line is; null when the formula cannot be evaluated
     */
    public function sample(string $formula): ?int
    {
        try {
            return $this->formulas->evaluate($formula, [
                'width_mm' => self::SAMPLE_WIDTH_MM, 'height_mm' => self::SAMPLE_HEIGHT_MM, 'quantity' => 1,
                'area_mm2' => self::AREA_MM2, 'billable_area_mm2' => self::AREA_MM2,
            ])->ceil();
        } catch (FormulaException) {
            return null;
        }
    }
}
