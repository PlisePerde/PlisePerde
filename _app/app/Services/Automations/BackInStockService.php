<?php

declare(strict_types=1);

namespace App\Services\Automations;

use App\Data\Pricing\PriceRequest;
use App\Data\Pricing\ValidConfiguration;
use App\Enums\PublicationStatus;
use App\Exceptions\Pricing\InvalidConfigurationException;
use App\Mail\BackInStockConfirmMail;
use App\Mail\BackInStockMail;
use App\Models\Product;
use App\Services\Identity\EmailKey;
use App\Services\Inventory\StockAvailability;
use App\Services\Localization\ShopClock;
use App\Services\Messaging\Mail\MailDispatcher;
use App\Services\Messaging\MessageKey;
use App\Services\Notifications\MemberNews;
use App\Services\Pricing\ConfigurationValidator;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\SlugRegistry;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

/**
 * "Tell me when it is back" (docs/03-domain/automations.md OTM-18…OTM-25). One open subscription per recipient and
 * configuration; the e-mail address must be confirmed before it is active (OTM-21); tokens are kept as digests only.
 */
final readonly class BackInStockService
{
    private const int CHUNK = 200;

    public function __construct(private StockAvailability $availability, private ConfigurationValidator $validator, private SlugRegistry $slugs, private ContentUrl $urls, private ShopClock $clock, private MailDispatcher $dispatcher) {}

    /**
     * @param  array{width_mm: int|null, height_mm: int|null, option_ids: list<int>, quantity: int, variant_id: int|null}  $configuration
     */
    public function subscribe(int $productId, array $configuration, string $email, string $locale, ?int $userId): void
    {
        $recipient = EmailKey::of($email);
        $key = 'email:'.$recipient.':'.$productId.':'.sha1(json_encode($configuration, JSON_THROW_ON_ERROR));

        $this->closeExpiredPending($key);

        if (DB::table('back_in_stock_subscriptions')->where('active_key', $key)->exists()) {
            return;
        }

        $confirm = bin2hex(random_bytes(20));
        $cancel = bin2hex(random_bytes(20));
        $now = now();
        $publicId = Str::upper((string) Str::ulid());

        try {
            DB::table('back_in_stock_subscriptions')->insert([
                'public_id' => $publicId, 'product_id' => $productId, 'variant_id' => $configuration['variant_id'], 'user_id' => $userId, 'channel' => 'email',
                'recipient_key' => $recipient, 'locale' => $locale, 'status' => 'pending_confirmation', 'active_key' => $key,
                'confirm_token_hash' => hash('sha256', $confirm), 'cancel_token_hash' => hash('sha256', $cancel), 'configuration' => json_encode($configuration, JSON_THROW_ON_ERROR),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The same request arrived twice at once: the other one holds the open subscription.
            return;
        }

        Mail::to($recipient)->send(new BackInStockConfirmMail($locale, $confirm, $cancel));
    }

    public function confirm(string $token): bool
    {
        return DB::table('back_in_stock_subscriptions')->where('confirm_token_hash', hash('sha256', $token))->where('status', 'pending_confirmation')->where('created_at', '>=', $this->confirmDeadline())
            ->update(['status' => 'active', 'confirm_token_hash' => null, 'confirmed_at' => now(), 'updated_at' => now()]) === 1;
    }

    public function exists(string $token, string $kind): bool
    {
        $query = DB::table('back_in_stock_subscriptions')->where($kind === 'confirm' ? 'confirm_token_hash' : 'cancel_token_hash', hash('sha256', $token))->whereIn('status', $kind === 'cancel' ? ['pending_confirmation', 'active', 'notified'] : ['pending_confirmation', 'active']);

        return ($kind === 'confirm' ? $query->where('created_at', '>=', $this->confirmDeadline()) : $query)->exists();
    }

    /**
     * The link of a "back in stock" message (OTM-25) belongs to a subscription that is already used up: it unsubscribes
     * the recipient from every subscription still waiting. The link of a confirmation message cancels only its own row.
     */
    public function cancelByToken(string $token): bool
    {
        $digest = hash('sha256', $token);
        $notified = DB::table('back_in_stock_subscriptions')->where('cancel_token_hash', $digest)->where('status', 'notified')->value('recipient_key');

        if (is_string($notified)) {
            $this->close(DB::table('back_in_stock_subscriptions')->where('recipient_key', $notified), 'cancelled_by_recipient', false);

            return true;
        }

        return $this->close(DB::table('back_in_stock_subscriptions')->where('cancel_token_hash', hash('sha256', $token)), 'cancelled_by_recipient');
    }

    public function cancelOwn(string $publicId, int $userId): bool
    {
        return $this->close(DB::table('back_in_stock_subscriptions')->where('public_id', $publicId)->where('user_id', $userId), 'cancelled_by_recipient');
    }

    /**
     * The office closes an open subscription because the person asked for it.
     */
    public function cancelByStaff(string $publicId): bool
    {
        return $this->close(DB::table('back_in_stock_subscriptions')->where('public_id', $publicId), 'cancelled_by_staff');
    }

    /**
     * OTM-24: open subscriptions of a product that is no longer published are closed without a message.
     */
    public function closeUnavailableProducts(): int
    {
        $this->closeExpiredPending();

        $ids = DB::table('back_in_stock_subscriptions as s')->join('products as p', 'p.id', '=', 's.product_id')->whereIn('s.status', ['pending_confirmation', 'active'])
            ->where('p.status', '!=', PublicationStatus::Published->value)
            ->pluck('s.id')->all();

        return $ids === [] ? 0 : DB::table('back_in_stock_subscriptions')->whereIn('id', $ids)->update(['status' => 'cancelled', 'active_key' => null, 'closed_reason' => 'product_unavailable', 'updated_at' => now()]);
    }

    /**
     * OTM-23: active subscriptions in order of sign-up, within the daily limit; one message each, then closed.
     */
    public function notifyDue(): int
    {
        $today = $this->clock->now()->startOfDay()->utc();
        $remaining = config()->integer('automations.back_in_stock_daily_limit') - DB::table('back_in_stock_subscriptions')->where('notified_at', '>=', $today)->count();
        $sent = 0;

        DB::table('back_in_stock_subscriptions')->where('status', 'active')->orderBy('id')->chunkById(self::CHUNK, function (Collection $rows) use (&$sent, $remaining): bool {
            $products = Product::query()->whereIn('id', $rows->pluck('product_id')->unique()->all())->get()->keyBy('id');

            foreach ($rows as $row) {
                if ($sent >= $remaining) {
                    return false;
                }

                $sent += $this->notify($row, $products->get((int) $row->product_id)) ? 1 : 0;
            }

            return true;
        });

        return $sent;
    }

    private function notify(stdClass $row, ?Product $product): bool
    {
        $configuration = $this->configuration((int) $row->product_id, (string) $row->configuration);

        if (! $product instanceof Product || ! $configuration instanceof ValidConfiguration || ! $this->availability->isSellable($configuration) || $this->waveIsFull($row, $configuration)) {
            return false;
        }

        $link = $this->urls->absolute($this->slugs->slugOf($product, (string) $row->locale) ?? '', (string) $row->locale);

        $cancel = bin2hex(random_bytes(20));

        if (DB::table('back_in_stock_subscriptions')->where('id', $row->id)->where('status', 'active')->update(['status' => 'notified', 'active_key' => null, 'cancel_token_hash' => hash('sha256', $cancel), 'notified_at' => now(), 'updated_at' => now()]) !== 1) {
            return false;
        }

        try {
            $left = $this->dispatcher->send((string) $row->recipient_key, MessageKey::tag(new BackInStockMail((string) $row->locale, $link, $cancel), MessageKey::of('back_in_stock', 'subscription', (string) $row->public_id, '1', 'mail')));
        } catch (Throwable $exception) {
            $this->reopen($row);
            report($exception);

            return false;
        }

        if (! $left) {
            // The gate held the message back (channel switched off, blocked address, unfinished template): nobody was told, so the person keeps their place.
            $this->reopen($row);

            return false;
        }

        app(MemberNews::class)->backInStock($row->user_id === null ? null : (int) $row->user_id, (string) $row->public_id, $link);

        return true;
    }

    /**
     * OTM-23a: whether this window already told as many people about this product as its stock can serve; the others keep
     * their place in the queue (oldest first) for a later wave.
     */
    private function waveIsFull(stdClass $row, ValidConfiguration $configuration): bool
    {
        $times = $this->availability->sellableTimes($configuration);

        if ($times === null) {
            return false;
        }

        $told = DB::table('back_in_stock_subscriptions')->where('product_id', $row->product_id)->where('variant_id', $row->variant_id)
            ->where('notified_at', '>=', now()->subHours(config()->integer('automations.back_in_stock_wave_hours')))->count();

        return $told >= $times * config()->integer('automations.back_in_stock_per_unit');
    }

    private function confirmDeadline(): CarbonInterface
    {
        return now()->subHours(config()->integer('automations.back_in_stock_confirm_hours'));
    }

    /**
     * A request whose confirmation link ran out is closed, so the same person can ask again with a fresh link.
     */
    private function closeExpiredPending(?string $activeKey = null): void
    {
        DB::table('back_in_stock_subscriptions')->where('status', 'pending_confirmation')->where('created_at', '<', $this->confirmDeadline())
            ->when($activeKey !== null, static fn (Builder $query): Builder => $query->where('active_key', $activeKey))
            ->update(['status' => 'cancelled', 'active_key' => null, 'confirm_token_hash' => null, 'closed_reason' => 'confirmation_expired', 'updated_at' => now()]);
    }

    /**
     * The message could not be sent (mail server down): the subscription goes back to waiting so the next run tries again.
     */
    private function reopen(stdClass $row): void
    {
        try {
            DB::table('back_in_stock_subscriptions')->where('id', $row->id)->where('status', 'notified')
                ->update(['status' => 'active', 'active_key' => $row->active_key, 'cancel_token_hash' => $row->cancel_token_hash, 'notified_at' => null, 'updated_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            // The recipient subscribed again meanwhile; that newer open subscription covers them.
        }
    }

    private function configuration(int $productId, string $json): ?ValidConfiguration
    {
        /** @var array{width_mm: int|null, height_mm: int|null, option_ids: list<int>, quantity: int, variant_id: int|null} $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        try {
            return $this->validator->validate(new PriceRequest($productId, $data['variant_id'], $data['width_mm'], $data['height_mm'], $data['option_ids'], $data['quantity']));
        } catch (InvalidConfigurationException) {
            return null;
        }
    }

    private function close(Builder $query, string $reason, bool $single = true): bool
    {
        $closed = $query->whereIn('status', ['pending_confirmation', 'active'])->update(['status' => 'cancelled', 'active_key' => null, 'confirm_token_hash' => null, 'closed_reason' => $reason, 'updated_at' => now()]);

        return $single ? $closed === 1 : $closed >= 0;
    }
}
