<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Settings\AiBotSettings;

/**
 * The optional Content-Signal values (ai-llm.md AI-23): one line for robots.txt and the same values in `/ai.txt`. A signal that
 * contradicts the bot switches (AI-24) is reported to the editor; it is still written as set.
 */
final readonly class ContentSignals
{
    /** @var array<string, list<string>> signal => bot types that act on it */
    private const array SIGNAL_BOT_TYPES = ['search' => ['search'], 'ai-input' => ['search'], 'ai-train' => ['training']];

    public const string TDM_HEADER = 'tdm-reservation';

    private const string TDM_WHOLE_SITE = '/';

    public function __construct(private AiBotSettings $settings) {}

    /**
     * The TDM Reservation Protocol value (W3C TDMRep): 1 reserves the text and data mining rights, 0 does not. It is the
     * `ai-train` signal read the other way round, so the two can never contradict each other.
     */
    public function tdmReservation(): int
    {
        return $this->settings->content_signal_ai_train ? 0 : 1;
    }

    /**
     * The `/.well-known/tdmrep.json` document: one rule for the whole site.
     *
     * @return list<array{location: string, tdm-reservation: int}>
     */
    public function tdmRep(): array
    {
        return [['location' => self::TDM_WHOLE_SITE, 'tdm-reservation' => $this->tdmReservation()]];
    }

    public function isEnabled(): bool
    {
        return $this->settings->content_signal_enabled;
    }

    /**
     * `Content-Signal: search=yes, ai-input=yes, ai-train=no`
     */
    public function line(): string
    {
        $pairs = [];

        foreach ($this->values() as $signal => $allowed) {
            $pairs[] = $signal.'='.($allowed ? 'yes' : 'no');
        }

        return 'Content-Signal: '.implode(', ', $pairs);
    }

    /**
     * The `/ai.txt` body: the signal line and every bot that is switched off.
     */
    public function aiTxt(): string
    {
        $lines = ['User-agent: *', $this->line()];

        foreach ($this->bots() as $bot) {
            if ($this->isOff($bot['name'])) {
                $lines[] = '';
                $lines[] = 'User-agent: '.$bot['name'];
                $lines[] = 'Disallow: /';
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Signals set to "yes" while every bot that would act on them is switched off.
     *
     * @return list<string> signal names
     */
    public function conflicts(): array
    {
        $conflicts = [];

        foreach ($this->values() as $signal => $allowed) {
            $bots = array_filter($this->bots(), static fn (array $bot): bool => in_array($bot['type'], self::SIGNAL_BOT_TYPES[$signal], true));

            if ($allowed && $bots !== [] && array_all($bots, fn (array $bot): bool => $this->isOff($bot['name']))) {
                $conflicts[] = $signal;
            }
        }

        return $conflicts;
    }

    private function isOff(string $bot): bool
    {
        return ($this->settings->rules[$bot] ?? 'allow') === 'disallow';
    }

    /**
     * @return array<string, bool>
     */
    private function values(): array
    {
        return ['search' => $this->settings->content_signal_search, 'ai-input' => $this->settings->content_signal_ai_input, 'ai-train' => $this->settings->content_signal_ai_train];
    }

    /**
     * @return list<array{name: string, type: string}>
     */
    private function bots(): array
    {
        $bots = [];

        foreach (config()->array('ai_bots.bots') as $bot) {
            $bots[] = ['name' => (string) $bot['name'], 'type' => (string) $bot['type']];
        }

        return $bots;
    }
}
