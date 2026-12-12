<?php

declare(strict_types=1);

namespace App\Services\Operations;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The server verification procedure of docs/10-operations/hosting-plesk.md §3 (Q-08, HST-13), run by the application on the host
 * itself: PHP version, extensions, the Turkish ICU conversion, the database version and session settings, `mysqldump`,
 * `proc_open`/`symlink` and the writable folders. Each row is `ok`, `fail` or `warn`; the result goes into the table of STATUS.md.
 * What only a person on the host can answer (the Plesk cron screen, disk quota, outbound HTTPS) stays in the written procedure.
 */
final readonly class ServerCheck
{
    private const string MIN_PHP = '8.5.0';

    private const array EXTENSIONS = ['intl', 'pdo_mysql', 'pdo_sqlite', 'mbstring', 'bcmath', 'gd', 'zip', 'exif', 'fileinfo', 'opcache', 'openssl', 'curl', 'tokenizer', 'xml', 'ctype', 'dom'];

    private const int MIN_CLI_MEMORY_BYTES = 512 << 20;

    private const string COLLATION = 'utf8mb4_0900_ai_ci';

    private const string ISOLATION = 'REPEATABLE-READ';

    /** The drivers of the servers the shop runs on: MySQL 8.4, and MariaDB on the cPanel host. */
    private const array SQL_SERVER_DRIVERS = ['mysql', 'mariadb'];

    private const string MARIADB_VERSION = '10.6';

    private const string TURKISH_SAMPLE = 'istanbul ışık';

    private const string TURKISH_EXPECTED = 'İSTANBUL IŞIK';

    /**
     * @return list<array{check: string, status: string, detail: string}>
     */
    public function run(): array
    {
        $rows = [];
        $add = static function (string $check, string $status, string $detail) use (&$rows): void {
            $rows[] = ['check' => $check, 'status' => $status, 'detail' => $detail];
        };

        $add('php_version', version_compare(PHP_VERSION, self::MIN_PHP, '>=') ? 'ok' : 'fail', PHP_VERSION.' (needs '.self::MIN_PHP.'+)');

        $target = $this->targetPhp();

        if ($target !== null) {
            $add('php_target', version_compare(PHP_VERSION, $target, '>=') ? 'ok' : 'warn', PHP_VERSION.' (composer platform pins '.$target.')');
        }

        $pinned = $this->pinnedPhp();
        $add('php_patch', $pinned !== null && version_compare(PHP_VERSION, $pinned, '>=') ? 'ok' : 'warn', PHP_VERSION.' (composer platform pin '.($pinned ?? 'not readable').')');

        foreach (self::EXTENSIONS as $extension) {
            $add('ext_'.$extension, $this->extensionLoaded($extension) ? 'ok' : 'fail', $this->extensionLoaded($extension) ? 'loaded' : 'missing');
        }

        $add('intl_icu', 'ok', defined('INTL_ICU_VERSION') ? INTL_ICU_VERSION : 'unknown');
        $upper = function_exists('transliterator_transliterate') ? transliterator_transliterate('tr-Upper', self::TURKISH_SAMPLE) : false;
        $add('turkish_upper', $upper === self::TURKISH_EXPECTED ? 'ok' : 'fail', is_string($upper) ? $upper : 'transliterator missing');

        $disabled = array_filter(array_map(trim(...), explode(',', (string) ini_get('disable_functions'))));

        foreach (['proc_open', 'proc_get_status', 'escapeshellarg', 'symlink', 'exec'] as $function) {
            $usable = function_exists($function) && ! in_array($function, $disabled, true);
            $add('fn_'.$function, $usable ? 'ok' : 'fail', $usable ? 'usable' : 'disabled');
        }

        $memory = ini_get('memory_limit');
        $add('memory_limit', $this->hasMemory($memory) ? 'ok' : 'warn', $memory.' (command line needs '.(self::MIN_CLI_MEMORY_BYTES >> 20).'M or more)');
        $add('date_timezone', ini_get('date.timezone') === 'UTC' ? 'ok' : 'warn', (ini_get('date.timezone') ?: 'not set').' (HST-06: UTC)');
        $add('open_basedir', ini_get('open_basedir') === '' || ini_get('open_basedir') === false ? 'ok' : 'warn', ini_get('open_basedir') ?: 'none');

        foreach ([storage_path(), base_path('bootstrap/cache')] as $path) {
            $add('writable_'.basename($path), is_writable($path) ? 'ok' : 'fail', $path);
        }

        $add('mysqldump', $this->binary((string) config('ops_backup.dump.mysqldump_binary')) ? 'ok' : 'warn', (string) config('ops_backup.dump.mysqldump_binary'));

        return [...$rows, ...$this->database()];
    }

    /** OPcache registers as "Zend OPcache" and a PDO driver may be built in without its own extension entry, so both are asked by their real names. */
    private function extensionLoaded(string $extension): bool
    {
        return match (true) {
            $extension === 'opcache' => extension_loaded('Zend OPcache'),
            str_starts_with($extension, 'pdo_') => extension_loaded($extension) || in_array(substr($extension, 4), \PDO::getAvailableDrivers(), true),
            default => extension_loaded($extension),
        };
    }

    /** The exact version dependencies are resolved against (composer.json `config.platform.php`, TEK-02); an older host is reported. */
    private function targetPhp(): ?string
    {
        $manifest = json_decode((string) @file_get_contents(base_path('composer.json')), true);
        $version = is_array($manifest) ? ($manifest['config']['platform']['php'] ?? null) : null;

        return is_string($version) ? $version : null;
    }

    /** The production PHP version the dependencies were resolved for (composer.json config.platform.php, ADR 0090). */
    private function pinnedPhp(): ?string
    {
        $manifest = json_decode((string) @file_get_contents(base_path('composer.json')), true);
        $pin = is_array($manifest) ? ($manifest['config']['platform']['php'] ?? null) : null;

        return is_string($pin) ? $pin : null;
    }

    /**
     * @return list<array{check: string, status: string, detail: string}>
     */
    private function database(): array
    {
        try {
            $driver = DB::connection()->getDriverName();

            if (! in_array($driver, self::SQL_SERVER_DRIVERS, true)) {
                return [['check' => 'database', 'status' => 'warn', 'detail' => $driver.' (production runs MySQL 8.4 or MariaDB 10.6, ADR-0795)']];
            }

            // SHOW VARIABLES answers on both servers; the isolation variable is `transaction_isolation` on MySQL and `tx_isolation` before MariaDB 11.1.
            $variables = [];

            foreach (DB::select("SHOW GLOBAL VARIABLES WHERE Variable_name IN ('transaction_isolation', 'tx_isolation', 'collation_server', 'log_bin', 'log_bin_trust_function_creators')") as $variable) {
                $variables[(string) $variable->Variable_name] = (string) $variable->Value;
            }

            $isOn = static fn (string $name): bool => in_array($variables[$name] ?? '', ['ON', 'on', '1'], true);
            $isolation = $variables['transaction_isolation'] ?? $variables['tx_isolation'] ?? '';
            $collation = $variables['collation_server'] ?? '';
            $expectedCollation = $driver === 'mariadb' ? config()->string('database.connections.mariadb.collation') : self::COLLATION;
            $grants = array_values(array_map(static fn (object $grant): string => (string) (array_first((array) $grant) ?? ''), DB::select('SHOW GRANTS FOR CURRENT_USER')));
            $version = (string) DB::selectOne('SELECT VERSION() AS version')->version;
            $versionOk = $driver === 'mariadb' ? version_compare($version, self::MARIADB_VERSION, '>=') : str_starts_with($version, '8.4');

            return [
                ['check' => 'mysql_version', 'status' => $versionOk ? 'ok' : 'warn', 'detail' => $version],
                ['check' => 'mysql_isolation', 'status' => $isolation === self::ISOLATION ? 'ok' : 'warn', 'detail' => $isolation.' (expected '.self::ISOLATION.')'],
                ['check' => 'mysql_collation', 'status' => $collation === $expectedCollation ? 'ok' : 'warn', 'detail' => $collation.' (expected '.$expectedCollation.')'],
                ...$this->sessionRows(),
                ['check' => 'mysql_binlog', 'status' => $isOn('log_bin') ? 'ok' : 'warn', 'detail' => 'log_bin='.(int) $isOn('log_bin')],
                ...$this->triggerRows($grants, $isOn('log_bin'), $isOn('log_bin_trust_function_creators')),
            ];
        } catch (Throwable $exception) {
            return [['check' => 'database', 'status' => 'fail', 'detail' => class_basename($exception)]];
        }
    }

    /**
     * What the application's own connection runs with: stored times are UTC and the strict modes are on (TEK-11, ENV-04).
     *
     * @return list<array{check: string, status: string, detail: string}>
     */
    private function sessionRows(): array
    {
        $session = DB::selectOne('SELECT @@session.time_zone AS time_zone, @@session.sql_mode AS sql_mode');
        $zone = (string) ($session->time_zone ?? '');
        $modes = (string) ($session->sql_mode ?? '');

        return [
            ['check' => 'mysql_session_time_zone', 'status' => in_array($zone, ['+00:00', 'UTC'], true) ? 'ok' : 'fail', 'detail' => $zone],
            ['check' => 'mysql_session_sql_mode', 'status' => str_contains($modes, 'STRICT_TRANS_TABLES') ? 'ok' : 'fail', 'detail' => $modes],
        ];
    }

    /** True for "-1" (no limit) and for at least the amount the command line needs. */
    public function hasMemory(string $limit): bool
    {
        if ($limit === '-1') {
            return true;
        }

        $factor = match (substr($limit, -1)) {
            'G', 'g' => 1 << 30,
            'M', 'm' => 1 << 20,
            'K', 'k' => 1 << 10,
            default => 1,
        };

        return (int) $limit * $factor >= self::MIN_CLI_MEMORY_BYTES;
    }

    /**
     * The migrations create triggers (MIG-20), so the database account needs TRIGGER; with binary logging on, MySQL also asks for
     * SUPER unless `log_bin_trust_function_creators` is set. Read from the grants, nothing is created on the host.
     *
     * @param  array<array-key, string>  $grants  the lines of `SHOW GRANTS FOR CURRENT_USER`
     * @return list<array{check: string, status: string, detail: string}>
     */
    public function triggerRows(array $grants, bool $binaryLog, bool $trustCreators): array
    {
        $has = static fn (string $pattern): bool => preg_grep($pattern, $grants) !== [];
        $isSuper = $has('/^GRANT [^`]*\bSUPER\b[^`]* ON \*\.\* /') || $has('/^GRANT ALL PRIVILEGES ON \*\.\* /');
        $mayCreate = $isSuper || $has('/^GRANT [^`]*\b(TRIGGER|ALL PRIVILEGES)\b[^`]* ON /');
        $binlogAllows = ! $binaryLog || $trustCreators || $isSuper;

        return [
            ['check' => 'mysql_trigger_privilege', 'status' => $mayCreate ? 'ok' : 'fail', 'detail' => $mayCreate ? 'TRIGGER granted' : 'TRIGGER missing (migrations create triggers, MIG-20)'],
            ['check' => 'mysql_trigger_binlog', 'status' => $binlogAllows ? 'ok' : 'fail', 'detail' => $binlogAllows ? 'trigger creation allowed' : 'binary log on: set log_bin_trust_function_creators=1 on the server'],
        ];
    }

    private function binary(string $name): bool
    {
        if ($name === '') {
            return false;
        }

        if (str_contains($name, DIRECTORY_SEPARATOR)) {
            return is_executable($name);
        }

        return array_any(explode(PATH_SEPARATOR, (string) getenv('PATH')), fn ($directory): bool => $directory !== '' && is_executable($directory.DIRECTORY_SEPARATOR.$name));
    }
}
