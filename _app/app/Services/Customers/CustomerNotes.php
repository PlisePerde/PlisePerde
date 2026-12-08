<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\ShopClock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Internal staff notes on a customer (append only). Adding one is audited; the text itself is not copied into the audit log.
 */
final readonly class CustomerNotes
{
    public const int MAX_LENGTH = 2000;

    public function __construct(private AuditLogger $audit) {}

    public function add(Customer $customer, string $body, User $author): string
    {
        $body = trim($body);
        if ($body === '' || mb_strlen($body) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('A customer note needs 1 to '.self::MAX_LENGTH.' characters.');
        }

        $publicId = Str::upper((string) Str::ulid());
        DB::table('customer_notes')->insert(['public_id' => $publicId, 'user_id' => $customer->id, 'author_user_id' => $author->id, 'body' => $body, 'created_at' => now()]);
        $this->audit->record('customer', 'note_added', 'Customer note added', ['customer' => $customer->public_id, 'note' => $publicId], $customer, $author);

        return $publicId;
    }

    /**
     * @return array<int, array{author: string, body: string, at: string}>
     */
    public function recent(Customer $customer, int $limit = 50): array
    {
        return DB::table('customer_notes')->leftJoin('users', 'users.id', '=', 'customer_notes.author_user_id')
            ->where('customer_notes.user_id', $customer->id)->orderByDesc('customer_notes.id')->limit($limit)
            ->get(['users.name as author', 'customer_notes.body', 'customer_notes.created_at'])
            ->map(static fn (object $row): array => ['author' => (string) ($row->author ?? '—'), 'body' => (string) $row->body, 'at' => app(ShopClock::class)->panelDateTime($row->created_at.' UTC')])->all();
    }
}
