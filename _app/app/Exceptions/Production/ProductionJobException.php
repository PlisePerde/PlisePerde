<?php

declare(strict_types=1);

namespace App\Exceptions\Production;

use App\Exceptions\Concerns\HasUserMessage;
use RuntimeException;

final class ProductionJobException extends RuntimeException
{
    use HasUserMessage;

    private const string FAILURE_GROUP = 'production_job';

    public static function notAllowed(string $from, string $to): self
    {
        return self::because('not_allowed', "A production job cannot move from {$from} to {$to}.");
    }

    public static function materialPending(int $jobId): self
    {
        return self::because('material_pending', "Production job {$jobId} waits for material that has not arrived yet.");
    }

    public static function lotFragmented(string $materialCode): self
    {
        return self::because('lot_fragmented', "No single lot of material {$materialCode} covers the line; a line is cut from one lot (STK-32).", ['material' => $materialCode]);
    }

    public static function orderNotInProduction(int $orderId): self
    {
        return self::because('order_not_in_production', "Order {$orderId} is not in a state where its jobs can be started.");
    }

    public static function measurementPending(int $orderId): self
    {
        return self::because('measurement_pending', "Order {$orderId} waits for the on-site measurement before production can start (HZM-13).");
    }

    public static function reasonRequired(): self
    {
        return self::because('reason_required', 'This change needs a note.');
    }

    public static function notFound(string $publicId): self
    {
        return self::because('not_found', "Production job {$publicId} does not exist.");
    }

    public static function photoInvalid(): self
    {
        return self::because('photo_invalid', 'The file is not a usable image.');
    }

    public static function photoRequired(int $jobId): self
    {
        return self::because('photo_required', "Production job {$jobId} needs a quality-control photo before it can go back to rework (URT-19).");
    }

    public static function recipeRequired(int $jobId): self
    {
        return self::because('recipe_required', "Production job {$jobId} has no recipe and the workshop settings forbid starting such a job (B-002).");
    }

    public static function outOfTolerance(int $widthMm, int $heightMm, int $toleranceMm): self
    {
        return self::because('out_of_tolerance', "The measured size {$widthMm} × {$heightMm} mm is outside the ±{$toleranceMm} mm tolerance of the order (URT-20).", ['width' => $widthMm, 'height' => $heightMm, 'tolerance' => $toleranceMm]);
    }

    public static function checklistIncomplete(int $jobId): self
    {
        return self::because('checklist_incomplete', "Production job {$jobId} cannot pass while a quality checklist item is not ticked (URT-18).");
    }

    public static function unknownMaterial(int $jobId): self
    {
        return self::because('unknown_material', "A cut quantity names a material job {$jobId} does not hold, or is negative.");
    }

    public static function cutExceedsStock(string $materialCode): self
    {
        return self::because('cut_exceeds_stock', "Material {$materialCode} has not enough free stock for the extra cut quantity (STK-26).", ['material' => $materialCode]);
    }

    public static function wasteExceedsStock(string $materialCode): self
    {
        return self::because('waste_exceeds_stock', "Material {$materialCode} has not enough free stock to record this waste.", ['material' => $materialCode]);
    }

    public static function recalculationRefused(int $orderItemId): self
    {
        return self::because('recalculation_refused', "Order line {$orderItemId} cannot be recalculated: production started or today's recipe cannot produce it.");
    }

    public static function deliveryDateRefused(): self
    {
        return self::because('delivery_date_refused', 'The delivery date can only move to today or later on an open order.');
    }

    public static function noCapacity(int $jobId): self
    {
        return self::because('no_capacity', "No working day has capacity for production job {$jobId}.");
    }
}
