<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

use App\Services\Inventory\StockReconciler;
use App\Services\Settings\SettingsCatalog;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Database\Connection;
use Spatie\LaravelSettings\SettingsRepositories\DatabaseSettingsRepository;
use Throwable;

/**
 * The checks of backups-restore.md section 8 step 5 on the restored copy, beyond the row counts: schema version, an old
 * order reads back with its lines, the stock and payment equations hold, and the encrypted settings open with this
 * APP_KEY. A check whose table the archive does not hold is `skipped`; every other result is `ok` or `fail`.
 */
final readonly class RestoredDataChecks
{
    public function __construct(private StockReconciler $stock, private Encrypter $encrypter, private SettingsCatalog $catalog) {}

    /**
     * @return array<string, array{status: string, detail: string}>
     */
    public function run(Connection $restored): array
    {
        return [
            'schema_version' => $this->guard(fn (): array => $this->schemaVersion($restored)),
            'oldest_order' => $this->guard(fn (): array => $this->oldestOrder($restored)),
            'stock_equations' => $this->guard(fn (): array => $this->stockEquations($restored)),
            'payment_equations' => $this->guard(fn (): array => $this->paymentEquations($restored)),
            'encrypted_settings' => $this->guard(fn (): array => $this->encryptedSettings($restored)),
        ];
    }

    /**
     * @param  callable(): array{status: string, detail: string}  $check
     * @return array{status: string, detail: string}
     */
    private function guard(callable $check): array
    {
        try {
            return $check();
        } catch (Throwable $exception) {
            // A missing table means the archive does not hold that part (a partial test dump, an older release).
            $missing = preg_match('/no such table|doesn\'t exist/i', $exception->getMessage()) === 1;

            return ['status' => $missing ? 'skipped' : 'fail', 'detail' => class_basename($exception)];
        }
    }

    /**
     * A migration the archive has but this code does not know means the code is older than the data.
     *
     * @return array{status: string, detail: string}
     */
    private function schemaVersion(Connection $restored): array
    {
        $applied = array_map(strval(...), $restored->table('migrations')->pluck('migration')->all());
        $known = array_map(static fn (string $file): string => basename($file, '.php'), [...(glob(database_path('migrations/*.php')) ?: []), ...(glob(database_path('settings/*.php')) ?: [])]);
        $unknown = array_values(array_diff($applied, $known));
        $pending = count(array_diff($known, $applied));

        return $unknown === []
            ? ['status' => 'ok', 'detail' => count($applied).' applied, '.$pending.' pending']
            : ['status' => 'fail', 'detail' => 'unknown to this release: '.implode(', ', array_slice($unknown, 0, 5))];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function oldestOrder(Connection $restored): array
    {
        $order = $restored->table('orders')->orderBy('id')->first(['id', 'order_number']);

        if ($order === null) {
            return ['status' => 'skipped', 'detail' => 'the archive holds no order'];
        }

        $lines = $restored->table('order_items')->where('order_id', $order->id)->get(['product_title_snapshot']);
        $readable = $lines->isNotEmpty() && $lines->every(static fn (object $line): bool => (string) $line->product_title_snapshot !== '');

        return ['status' => $readable ? 'ok' : 'fail', 'detail' => $order->order_number.': '.$lines->count().' line(s)'];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function stockEquations(Connection $restored): array
    {
        $count = count($this->stock->findings($restored));

        return ['status' => $count === 0 ? 'ok' : 'fail', 'detail' => $count.' difference(s)'];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function paymentEquations(Connection $restored): array
    {
        $over = $restored->table('payment_provider_effects as e')
            ->join('payment_operations as p', 'p.id', '=', 'e.payment_operation_id')
            ->groupBy('p.payment_attempt_id')
            ->selectRaw("sum(case when e.effect_kind in ('refund', 'manual_refund', 'chargeback') then e.amount_minor else -e.amount_minor end) as balance")
            ->get()->filter(static fn (object $row): bool => (int) $row->balance > 0)->count();

        return ['status' => $over === 0 ? 'ok' : 'fail', 'detail' => $over.' attempt(s) refunded beyond capture'];
    }

    /**
     * @return array{status: string, detail: string}
     */
    private function encryptedSettings(Connection $restored): array
    {
        $read = 0;
        // The settings layer reads the restored copy: the same repository the application uses, pointed at its connection.
        $repository = new DatabaseSettingsRepository(['connection' => $restored->getName()]);

        foreach ($this->catalog->classesByGroup() as $class) {
            foreach ($class::encrypted() as $property) {
                $value = $repository->checkIfPropertyExists($class::group(), $property) ? $repository->getPropertyPayload($class::group(), $property) : null;

                if (is_string($value)) {
                    $this->encrypter->decrypt($value);
                    $read++;
                }
            }
        }

        return ['status' => 'ok', 'detail' => $read.' encrypted value(s) opened'];
    }
}
