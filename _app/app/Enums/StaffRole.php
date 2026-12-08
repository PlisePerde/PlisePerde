<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The seven staff roles (ROL-01). New roles need an explicit user decision.
 */
enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Sales = 'sales';
    case Workshop = 'workshop';
    case Accounting = 'accounting';
    case ContentEditor = 'content_editor';
    case Installer = 'installer';

    /**
     * Roles whose second factor can never be switched off by a setting (ADM-07, ROL-04).
     *
     * @return list<string>
     */
    public static function mfaBaseline(): array
    {
        return [self::SuperAdmin->value, self::Admin->value];
    }

    public function label(): string
    {
        return (string) __('admin.roles.'.$this->value);
    }

    /**
     * @return list<string> role names as stored in the roles table
     */
    public static function names(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
