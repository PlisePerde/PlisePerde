<?php

declare(strict_types=1);

namespace App\Services\Dealers;

use App\Models\DealerApplication;
use App\Models\User;
use App\Services\Identity\EmailKey;
use App\Services\Localization\ShopClock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * What staff should know before approving an application: the account that approval would turn into a dealer account, and
 * earlier applications with the same e-mail address or tax number.
 */
final readonly class DealerApplicantHistory
{
    public function __construct(private ShopClock $clock) {}

    public function account(DealerApplication $application): ?User
    {
        return User::query()->where('email_key', EmailKey::of($application->email))->first();
    }

    public function accountSummary(User $account): string
    {
        return (string) __('queue_hints.dealer_account', [
            'date' => $account->created_at === null ? '—' : $this->clock->panelDateTime($account->created_at->toDateTimeString().' UTC'),
            'group' => (string) (DB::table('customer_groups')->where('id', $account->getAttribute('customer_group_id'))->value('name') ?? '—'),
            'orders' => DB::table('orders')->where('user_id', $account->id)->count(),
        ]);
    }

    /**
     * @return list<string> one line per earlier application, newest first
     */
    public function earlier(DealerApplication $application): array
    {
        return array_values(DealerApplication::query()->whereKeyNot($application->id)->where('id', '<', $application->id)
            ->where(static function (Builder $same) use ($application): void {
                $same->where('email', $application->email);

                if (filled($application->tax_number)) {
                    $same->orWhere('tax_number', $application->tax_number);
                }
            })
            ->orderByDesc('id')->limit(10)->get()
            ->map(static fn (DealerApplication $earlier): string => $earlier->company_name.' · '.__('admin.dealer_applications.statuses.'.$earlier->status).(filled($earlier->decision_note) ? ' · '.$earlier->decision_note : ''))
            ->all());
    }
}
