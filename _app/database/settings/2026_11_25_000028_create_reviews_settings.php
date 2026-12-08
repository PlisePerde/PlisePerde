<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('reviews.title_max_chars');
        $this->migrator->add('reviews.body_min_chars');
        $this->migrator->add('reviews.body_max_chars');
        $this->migrator->add('reviews.max_photos', 5);
        $this->migrator->add('reviews.question_max_chars');
    }
};
