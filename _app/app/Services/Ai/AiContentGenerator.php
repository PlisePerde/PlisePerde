<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Data\Ai\AiCompletion;
use App\Enums\AiContentType;
use App\Exceptions\Ai\AiContentException;
use App\Models\AiGeneration;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Asks the configured provider for a text and records the answer (ICR-55, ICR-59, ICR-63). Nothing in the catalog or content
 * changes here: the result only waits as a preview until it is applied.
 */
final readonly class AiContentGenerator
{
    /** Kind of the note that says the provider's answer was cut at the output limit. */
    public const string TRUNCATED = 'truncated';

    public function __construct(
        private AiProviders $providers,
        private AiFactsLoader $facts,
        private AiPromptBuilder $prompts,
        private PersonalDataGuard $guard,
        private ContentConflictChecker $conflicts,
        private AuditLogger $audit,
        private AiUsageLimit $limit,
    ) {}

    /**
     * @throws AiContentException
     */
    public function generate(User $user, AiContentType $type, string $locale, ?int $targetId, ?string $topic, ?string $instruction): AiGeneration
    {
        $driver = $this->providers->driver();

        if ($type->needsTopic() && trim((string) $topic) === '') {
            throw AiContentException::topicRequired();
        }

        $this->guard->assertClean($topic, $instruction);
        $facts = $this->facts->load($type, $targetId, $locale);
        $prompt = $this->prompts->build($type, $locale, $facts, $topic, $instruction);

        try {
            $completion = $this->limit->guard($user->id, fn (): AiCompletion => $driver->complete($prompt, $this->providers->model()));
        } catch (AiContentException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('AI provider call failed.', ['provider' => $this->providers->name(), 'exception' => $exception::class]);

            throw AiContentException::providerFailed();
        }

        $answer = trim($completion->text);
        $limit = config()->integer('ai.max_output_chars');
        $text = mb_substr($answer, 0, $limit);

        if ($text === '') {
            throw AiContentException::emptyAnswer();
        }

        $notes = $this->conflicts->review($type, $text, $facts)['notes'];

        if (mb_strlen($answer) > $limit) {
            $notes[] = ['kind' => self::TRUNCATED, 'found' => (string) $limit];
        }

        $generation = AiGeneration::query()->create([
            'user_id' => $user->id,
            'content_type' => $type,
            'locale' => $locale,
            'target_id' => $targetId,
            'provider' => (string) $this->providers->name(),
            'model' => $completion->model ?? $this->providers->model(),
            'topic' => $topic === null || trim($topic) === '' ? null : trim($topic),
            'instruction' => $instruction === null || trim($instruction) === '' ? null : trim($instruction),
            'output' => $text,
            'input_tokens' => $completion->inputTokens,
            'output_tokens' => $completion->outputTokens,
            'warnings' => $notes ?: null,
            'status' => AiGeneration::STATUS_GENERATED,
        ]);

        $this->audit->record('content', 'ai_generated', 'AI text generated', ['type' => $type->value, 'locale' => $locale, 'provider' => $generation->provider], $generation, $user);

        return $generation;
    }
}
