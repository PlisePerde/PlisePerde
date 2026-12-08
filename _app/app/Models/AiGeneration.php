<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiContentType;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One AI text generation and what became of it (docs/04-database/schema/content.md §6, ICR-63).
 *
 * @property int $id
 * @property string $public_id
 * @property int|null $user_id
 * @property AiContentType $content_type
 * @property string $locale
 * @property int|null $target_id
 * @property string $provider
 * @property string|null $model
 * @property string|null $topic
 * @property string|null $instruction
 * @property string $output
 * @property int|null $input_tokens
 * @property int|null $output_tokens
 * @property list<array{kind: string, found: string}>|null $warnings
 * @property string $status
 * @property Carbon|null $applied_at
 * @property string|null $applied_to
 */
#[Fillable(['user_id', 'content_type', 'locale', 'target_id', 'provider', 'model', 'topic', 'instruction', 'output', 'warnings', 'status', 'applied_at', 'applied_to', 'input_tokens', 'output_tokens'])]
final class AiGeneration extends Model
{
    use HasPublicId;

    public const string STATUS_GENERATED = 'generated';

    public const string STATUS_APPLIED = 'applied';

    protected function casts(): array
    {
        return ['content_type' => AiContentType::class, 'warnings' => 'array', 'applied_at' => 'datetime'];
    }
}
