<?php

declare(strict_types=1);

namespace App\Exceptions\Concerns;

use Illuminate\Support\Facades\Lang;

/**
 * Lets a domain exception carry a translation key next to its English log message. The log message names the rule (`IAD-12: ...`);
 * what a customer or staff member reads comes from `lang/{locale}/failures.php` through `userMessage()` (AGENTS: interface texts
 * live only in `lang/`, and a rule code never reaches the screen).
 */
trait HasUserMessage
{
    /** Key below the exception's group in `lang/{locale}/failures.php`. */
    public string $reason = 'generic';

    /** @var array<string, int|string> */
    public array $replace = [];

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function because(string $reason, string $message, array $replace = []): self
    {
        $exception = new self($message);
        $exception->reason = $reason;
        $exception->replace = $replace;

        return $exception;
    }

    public function userMessage(): string
    {
        $key = 'failures.'.self::FAILURE_GROUP.'.'.$this->reason;

        if (! Lang::has($key)) {
            return (string) __('failures.'.self::FAILURE_GROUP.'.generic');
        }

        return (string) (isset($this->replace['count']) ? trans_choice($key, (int) $this->replace['count'], $this->replace) : __($key, $this->replace));
    }
}
