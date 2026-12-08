<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Exceptions\Ai\AiContentException;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * How often one person may ask the provider, and never twice at the same time (BM-03). A refused request costs nothing:
 * it never reaches the provider.
 */
final readonly class AiUsageLimit
{
    private const int HOUR_SECONDS = 3600;

    private const int DAY_SECONDS = 86400;

    private const int LOCK_SECONDS = 180;

    public function __construct(private RateLimiter $limiter) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $request
     * @return TResult
     *
     * @throws AiContentException
     */
    public function guard(int $userId, Closure $request): mixed
    {
        $windows = [
            ['ai-content:hour:'.$userId, config()->integer('ai.limits.per_hour'), self::HOUR_SECONDS],
            ['ai-content:day:'.$userId, config()->integer('ai.limits.per_day'), self::DAY_SECONDS],
        ];

        foreach ($windows as [$key, $limit]) {
            if ($this->limiter->tooManyAttempts($key, $limit)) {
                throw AiContentException::limitReached();
            }
        }

        $lock = Cache::lock('ai-content:running:'.$userId, self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw AiContentException::alreadyRunning();
        }

        try {
            foreach ($windows as [$key, , $seconds]) {
                $this->limiter->hit($key, $seconds);
            }

            return $request();
        } finally {
            $lock->release();
        }
    }

    /**
     * The tokens of the stored texts of the last `ai.limits.usage_window_days` days, of one person or of everybody. Texts of a
     * provider that does not count add nothing.
     *
     * @return array{input: int, output: int}
     */
    public function tokensInWindow(?int $userId): array
    {
        $sums = DB::table('ai_generations')->when($userId !== null, static fn ($query) => $query->where('user_id', $userId))
            ->where('created_at', '>=', now()->subDays(config()->integer('ai.limits.usage_window_days')))
            ->selectRaw('COALESCE(SUM(input_tokens), 0) as input_total, COALESCE(SUM(output_tokens), 0) as output_total')->first();

        return ['input' => (int) ($sums->input_total ?? 0), 'output' => (int) ($sums->output_total ?? 0)];
    }

    /**
     * The person's stored texts of the last 24 hours.
     */
    public function madeToday(int $userId): int
    {
        return DB::table('ai_generations')->where('user_id', $userId)->where('created_at', '>=', now()->subDay())->count();
    }
}
