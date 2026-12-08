<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('ai_bots.rules', [
            'GPTBot' => 'allow',
            'OAI-SearchBot' => 'allow',
            'ChatGPT-User' => 'allow',
            'ClaudeBot' => 'allow',
            'Claude-User' => 'allow',
            'Claude-SearchBot' => 'allow',
            'PerplexityBot' => 'allow',
            'Perplexity-User' => 'allow',
            'Google-Extended' => 'allow',
            'GoogleOther' => 'allow',
            'Applebot-Extended' => 'allow',
            'Bytespider' => 'allow',
            'CCBot' => 'allow',
            'Amazonbot' => 'allow',
            'meta-externalagent' => 'allow',
            'Diffbot' => 'allow',
            'YouBot' => 'allow',
            'AI2Bot' => 'allow',
            'cohere-ai' => 'allow',
            'MistralAI-User' => 'allow',
            'DuckAssistBot' => 'allow',
            'TimpiBot' => 'allow',
        ]);
        $this->migrator->add('ai_bots.content_signal_enabled', false);
        $this->migrator->add('ai_bots.llms_full_max_kilobytes', 5120);
    }
};
