<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Illuminate\Support\Facades\DB;

/**
 * Recognises a customer's full name in an editor's free text (ICR-63, "no customer name in a prompt"): every pair of adjacent
 * capitalised words is compared with the names of accounts without a staff role and of order contacts.
 */
final class CustomerNameGuard
{
    private const string WORD_PAIR = '/(?=(\p{Lu}[\p{Ll}\p{M}\']+)[ \t]+(\p{Lu}[\p{Ll}\p{M}\']+))\b/u';

    /** A prompt is short; this bounds the lookups a pasted text could cause. */
    private const int MAX_PAIRS = 60;

    public function mentionsCustomer(string $text): bool
    {
        if (preg_match_all(self::WORD_PAIR, $text, $matches, PREG_SET_ORDER) === 0) {
            return false;
        }

        foreach (array_slice($matches, 0, self::MAX_PAIRS) as $match) {
            [, $first, $last] = $match;

            if (DB::table('order_contacts')->where('first_name', $first)->where('last_name', $last)->exists()
                || DB::table('users')->where('first_name', $first)->where('last_name', $last)->whereNotExists(static fn ($roles) => $roles->selectRaw('1')->from('model_has_roles')->whereColumn('model_has_roles.model_id', 'users.id'))->exists()) {
                return true;
            }
        }

        return false;
    }
}
