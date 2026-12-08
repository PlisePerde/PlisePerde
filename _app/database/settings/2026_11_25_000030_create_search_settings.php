<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('search.suggest_min_chars', 2);
        $this->migrator->add('search.suggest_debounce_ms', 200);
        $this->migrator->add('search.suggest_limit_per_group', [
            'product' => 6,
            'other' => 3,
        ]);
        $this->migrator->add('search.recent_max_items', 5);
        $this->migrator->add('search.typo_trigger_max_results', 0);
        $this->migrator->add('search.typo_max_distance', [
            'up_to_4_chars' => 1,
            'other' => 2,
        ]);
        $this->migrator->add('search.popular_cache_seconds', 300);
        $this->migrator->add('search.max_query_length', 100);
    }
};
