<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The first Laravel-generated tables used `timestamp()` / `timestamps()`, which MySQL stores as TIMESTAMP (range ends in 2038, value
 * follows the session zone). The database contract wants DATETIME in UTC everywhere (DBC-06, MIG-06). Every column keeps its nullability
 * and default; the connection runs in +00:00, so stored moments do not move. MySQL only: SQLite keeps both names as the same type.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, string>> table => column => "NULL" | "NOT NULL DEFAULT CURRENT_TIMESTAMP"
     */
    private const array COLUMNS = [
        'users' => ['email_verified_at' => 'NULL', 'created_at' => 'NULL', 'updated_at' => 'NULL'],
        'password_reset_tokens' => ['created_at' => 'NULL'],
        'failed_jobs' => ['failed_at' => 'NOT NULL DEFAULT CURRENT_TIMESTAMP'],
        'settings' => ['created_at' => 'NULL', 'updated_at' => 'NULL'],
        'notifications' => ['read_at' => 'NULL', 'created_at' => 'NULL', 'updated_at' => 'NULL'],
        'segments' => ['created_at' => 'NULL', 'updated_at' => 'NULL'],
        'order_number_sequences' => ['updated_at' => 'NULL'],
        'whatsapp_template_approvals' => ['created_at' => 'NULL', 'updated_at' => 'NULL'],
    ];

    public function up(): void
    {
        $this->convert('DATETIME');
    }

    public function down(): void
    {
        $this->convert('TIMESTAMP');
    }

    private function convert(string $type): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::COLUMNS as $table => $columns) {
            $definitions = [];

            foreach ($columns as $column => $rule) {
                $definitions[] = "MODIFY `{$column}` {$type} {$rule}";
            }

            DB::statement("ALTER TABLE `{$table}` ".implode(', ', $definitions));
        }
    }
};
