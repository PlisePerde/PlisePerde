<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Services\Localization\Locales;
use App\Services\Localization\MissingTranslations;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Which active languages a notification template renders in with its sample data, for the "languages" column of the template
 * list (a language that fails to render would send a broken mail). Remembered briefly, since it renders every template.
 */
final readonly class TemplateLanguageCoverage
{
    public function __construct(private NotificationTemplates $templates, private Locales $locales) {}

    /**
     * @return array{ready: list<string>, missing: list<string>}
     */
    public function for(string $key): array
    {
        $codes = $this->locales->codes();

        /** @var array{ready: list<string>, missing: list<string>} */
        return Cache::remember('notification_template_languages:'.$key.':'.implode(',', $codes), config()->integer('template_languages.cache_seconds'), function () use ($key, $codes): array {
            $ready = [];
            $missing = [];

            foreach ($codes as $code) {
                $this->renders($key, $code) ? $ready[] = $code : $missing[] = $code;
            }

            return ['ready' => $ready, 'missing' => $missing];
        });
    }

    private function renders(string $key, string $code): bool
    {
        try {
            [$html, $missing] = app(MissingTranslations::class)->collect(fn (): string => $this->templates->html($key, $code));

            return $html !== '' && $missing === [];
        } catch (Throwable) {
            return false;
        }
    }
}
