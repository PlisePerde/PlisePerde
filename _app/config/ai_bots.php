<?php

declare(strict_types=1);

/*
| AI crawlers and AI control tokens named in robots.txt (docs/07-seo-geo/ai-llm.md AI-18, AI-21). Adding a bot is a change
| here only; the per-bot allow/disallow switch lives in the `ai_bots.rules` setting (default: all allowed).
*/
return [
    'bots' => [
        ['name' => 'GPTBot', 'owner' => 'OpenAI', 'type' => 'training'],
        ['name' => 'OAI-SearchBot', 'owner' => 'OpenAI', 'type' => 'search'],
        ['name' => 'ChatGPT-User', 'owner' => 'OpenAI', 'type' => 'user'],
        ['name' => 'ClaudeBot', 'owner' => 'Anthropic', 'type' => 'training'],
        ['name' => 'Claude-User', 'owner' => 'Anthropic', 'type' => 'user'],
        ['name' => 'Claude-SearchBot', 'owner' => 'Anthropic', 'type' => 'search'],
        ['name' => 'PerplexityBot', 'owner' => 'Perplexity', 'type' => 'search'],
        ['name' => 'Perplexity-User', 'owner' => 'Perplexity', 'type' => 'user'],
        ['name' => 'Google-Extended', 'owner' => 'Google', 'type' => 'control'],
        ['name' => 'GoogleOther', 'owner' => 'Google', 'type' => 'crawler'],
        ['name' => 'Applebot-Extended', 'owner' => 'Apple', 'type' => 'control'],
        ['name' => 'Bytespider', 'owner' => 'ByteDance', 'type' => 'crawler'],
        ['name' => 'CCBot', 'owner' => 'Common Crawl', 'type' => 'dataset'],
        ['name' => 'Amazonbot', 'owner' => 'Amazon', 'type' => 'crawler'],
        ['name' => 'meta-externalagent', 'owner' => 'Meta', 'type' => 'crawler'],
        ['name' => 'Diffbot', 'owner' => 'Diffbot', 'type' => 'crawler'],
        ['name' => 'YouBot', 'owner' => 'You.com', 'type' => 'search'],
        ['name' => 'AI2Bot', 'owner' => 'Allen Institute for AI', 'type' => 'research'],
        ['name' => 'cohere-ai', 'owner' => 'Cohere', 'type' => 'access'],
        ['name' => 'MistralAI-User', 'owner' => 'Mistral', 'type' => 'user'],
        ['name' => 'DuckAssistBot', 'owner' => 'DuckDuckGo', 'type' => 'answer'],
        ['name' => 'TimpiBot', 'owner' => 'Timpi', 'type' => 'search'],
    ],
];
