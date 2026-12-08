<?php

declare(strict_types=1);

namespace App\Actions\Localization;

use App\Exceptions\Localization\LocaleActivationException;
use App\Models\Locale;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\LocaleReadiness;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/**
 * The only way a language is switched on or off (DIL-17): switching on needs a clean readiness check, the default language
 * is always on. The cache versions follow through LocaleObserver, so sitemap, hreflang and pages change together.
 */
final readonly class SetLocaleActive
{
    public function __construct(private LocaleReadiness $readiness, private AuditLogger $audit) {}

    /**
     * @throws LocaleActivationException
     */
    public function handle(Locale $locale, bool $active, ?Authenticatable $actor = null): void
    {
        $changed = DB::transaction(function () use ($locale, $active): bool {
            $fresh = Locale::query()->whereKey($locale->getKey())->lockForUpdate()->firstOrFail();

            if ($fresh->is_active === $active) {
                return false;
            }

            if (! $active && $fresh->is_default) {
                throw LocaleActivationException::defaultLanguage();
            }

            if ($active && ($problems = $this->readiness->problems($fresh->code)) !== []) {
                throw LocaleActivationException::notReady($problems);
            }

            $fresh->update(['is_active' => $active]);

            return true;
        });

        $locale->refresh();

        if ($changed) {
            $this->audit->record('settings', $active ? 'locale_activated' : 'locale_deactivated', $active ? 'Language switched on' : 'Language switched off', ['code' => $locale->code], $locale, $actor);
        }
    }
}
