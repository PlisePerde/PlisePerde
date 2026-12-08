<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * Creates a draft price table from validated text and records who, from which file, how big it is and how much it changes
 * against the table in force (pricing-engine.md §3). Shared by the pasted-text action and the queued file import.
 */
final readonly class PriceTableDraft
{
    public function __construct(private PriceMatrixImporter $importer, private PriceMatrixDiff $diff, private AuditLogger $audit) {}

    /**
     * @throws PriceMatrixImportException
     */
    public function create(Product $product, string $name, string $family, string $table, User $user, ?string $source): PriceMatrix
    {
        $draft = $this->importer->createDraft($product, $name, $family, $table, $user, $source);
        $this->audit->record('pricing', 'draft_created', 'Price table draft_created', ['price_matrix' => $draft->code_key, 'source' => $source] + $this->diff->summary($draft, $this->diff->previousOf($draft)), $draft, $user);

        return $draft;
    }
}
