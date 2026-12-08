<?php

declare(strict_types=1);

namespace App\Services\Invoicing;

/**
 * The Paraşüt credential keys in the words of the settings form (CM-02).
 */
final class ParasutCredentialNames
{
    private const string CONNECTION_TOKEN = 'refresh_token';

    /**
     * @param  list<string>  $keys
     */
    public static function listed(array $keys): string
    {
        return implode(', ', array_map(static function (string $key): string {
            if ($key === self::CONNECTION_TOKEN) {
                return (string) __('e_invoice.page.account_not_linked');
            }

            return trans()->has('e_invoice.page.'.$key) ? (string) __('e_invoice.page.'.$key) : $key;
        }, $keys));
    }
}
