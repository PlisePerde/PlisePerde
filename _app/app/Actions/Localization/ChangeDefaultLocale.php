<?php

declare(strict_types=1);

namespace App\Actions\Localization;

use App\Models\Locale;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Moves the single default flag to another active language. The old default is released first
 * so the unique default_key index never sees two defaults. The move is audited with the old and the new default.
 */
final readonly class ChangeDefaultLocale
{
    public function __construct(private AuditLogger $audit) {}

    public function handle(Locale $locale, ?Authenticatable $actor = null): void
    {
        if (! $locale->is_active) {
            throw new InvalidArgumentException('An inactive language cannot become the default.');
        }

        if ($locale->is_default) {
            return;
        }

        $previous = null;

        DB::transaction(static function () use ($locale, &$previous): void {
            $current = Locale::query()->where('is_default', true)->lockForUpdate()->first();
            $previous = $current?->code;

            if ($current instanceof Locale) {
                $current->forceFill(['is_default' => false, 'default_key' => null])->save();
            }

            $locale->forceFill(['is_default' => true, 'default_key' => 'default'])->save();
        });

        $this->audit->record('settings', 'locale_default_changed', 'Default language changed', ['from' => $previous, 'to' => $locale->code], $locale, $actor);
    }
}
