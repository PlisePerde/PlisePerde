<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The current e-mail marketing choice of everyone who ever confirmed the newsletter form (IYS-08, IYS-09): a read view over the
 * append-only `consents` ledger. ConsentLedger owns every write.
 *
 * @property int $id
 * @property string $recipient_key
 * @property string $action
 * @property string $source
 * @property string $iys_sync_status
 * @property Carbon $occurred_at
 * @property Carbon|null $iys_synced_at
 */
final class NewsletterSubscriber extends Model
{
    private const string CHANNEL = 'email';

    private const string PURPOSE = 'marketing';

    private const string SIGN_UP_SOURCE = 'newsletter_form';

    #[\Override]
    protected $table = 'consents';

    #[\Override]
    public $timestamps = false;

    #[\Override]
    protected $hidden = ['source_ip_hash'];

    protected static function booted(): void
    {
        self::addGlobalScope('current_newsletter_choice', static function (Builder $query): void {
            $query->whereRaw('consents.channel = ? and consents.purpose = ?', [self::CHANNEL, self::PURPOSE])
                ->whereExists(static fn (\Illuminate\Database\Query\Builder $signUp) => $signUp->from('consents as signed')
                    ->whereColumn('signed.recipient_key', 'consents.recipient_key')->where('signed.channel', self::CHANNEL)->where('signed.source', self::SIGN_UP_SOURCE))
                ->whereNotExists(static fn (\Illuminate\Database\Query\Builder $newer) => $newer->from('consents as newer')
                    ->whereColumn('newer.recipient_key', 'consents.recipient_key')->where('newer.channel', self::CHANNEL)->where('newer.purpose', self::PURPOSE)
                    ->where(static fn (\Illuminate\Database\Query\Builder $later) => $later->whereColumn('newer.occurred_at', '>', 'consents.occurred_at')
                        ->orWhere(static fn (\Illuminate\Database\Query\Builder $tie) => $tie->whereColumn('newer.occurred_at', 'consents.occurred_at')->whereColumn('newer.id', '>', 'consents.id'))));
        });
    }

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime', 'iys_synced_at' => 'datetime'];
    }
}
