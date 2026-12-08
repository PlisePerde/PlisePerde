<?php

declare(strict_types=1);

namespace App\Services\Documents;

use App\Models\Order;
use App\Models\User;
use App\Services\Localization\Locales;

/**
 * The language of a customer document (DOK-10, the order of notifications.md BLD-12): the member's profile language, then
 * the language of the order (or request), then the shop's default language. Only languages the shop serves count.
 */
final readonly class DocumentLocale
{
    public function __construct(private Locales $locales) {}

    public function forOrder(Order $order): string
    {
        return $this->resolve($order->user_id, $order->locale);
    }

    public function resolve(?int $userId, ?string $recordLocale): string
    {
        $profile = $userId === null ? null : User::query()->whereKey($userId)->value('preferred_locale');

        foreach ([$profile, $recordLocale] as $candidate) {
            if (is_string($candidate) && $this->locales->isActive($candidate)) {
                return $candidate;
            }
        }

        return $this->locales->default()->code;
    }
}
