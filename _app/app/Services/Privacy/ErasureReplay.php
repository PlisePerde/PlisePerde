<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Exceptions\LastSuperAdminException;
use App\Exceptions\Privacy\AccountDeletionException;
use App\Exceptions\ProtectedAccountException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * RET-10 / SSY-10: a restored backup brings erased accounts back, so completed erasures are applied again before the
 * site opens. Requests completed after the backup are not in it; their account ids travel in a ledger written from the
 * database that is about to be replaced. The ledger holds public ids only, never personal data.
 */
final readonly class ErasureReplay
{
    public function __construct(private AccountAnonymizer $anonymizer) {}

    /**
     * @return list<string> the public ids of every erased account
     */
    public function ledger(): array
    {
        return array_values(User::query()->where('status', User::STATUS_ANONYMIZED)->orderBy('id')->get(['public_id'])
            ->map(static fn (User $user): string => (string) $user->public_id)->all());
    }

    /**
     * @param  list<string>  $ledger
     * @return array{erased: list<string>, blocked: list<string>} public ids erased now and those that need a person
     */
    public function replay(array $ledger): array
    {
        $completed = DB::table('privacy_requests')->where('kind', 'erasure')->where('status', 'completed')->whereNotNull('user_id')->select('user_id');
        $users = User::query()
            ->where('status', '!=', User::STATUS_ANONYMIZED)
            ->where(static fn ($query) => $query->whereIn('public_id', $ledger)->orWhereIn('id', $completed))
            ->orderBy('id')
            ->get();

        $result = ['erased' => [], 'blocked' => []];

        foreach ($users as $user) {
            try {
                $this->anonymizer->anonymize($user, notify: false);
                $result['erased'][] = (string) $user->public_id;
            } catch (AccountDeletionException|LastSuperAdminException|ProtectedAccountException) {
                $result['blocked'][] = (string) $user->public_id;
            }
        }

        return $result;
    }
}
