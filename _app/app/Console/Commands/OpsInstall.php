<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\FirstSuperAdmin;
use App\Services\Operations\MfaEnforcementCheck;
use App\Services\Operations\SchedulerCronEntry;
use App\Services\Operations\SchemaInstaller;
use App\Services\Routing\AdminPathChanger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Illuminate\Validation\ValidationException;
use RuntimeException;

#[Signature('ops:install
    {--name= : Name of the first super admin (required with --no-interaction)}
    {--email= : E-mail of the first super admin (required with --no-interaction)}
    {--password-env= : Name of the environment variable holding the first super admin password; the password itself is never an option}')]
#[Description('Live install: forward migrations, reference data, first super admin, unguessable admin path, 2FA and cron checks (T-2.17.08)')]
final class OpsInstall extends Command
{
    public function handle(SchemaInstaller $schema, FirstSuperAdmin $superAdmin, AdminPathChanger $adminPath, MfaEnforcementCheck $mfa, SchedulerCronEntry $cron): int
    {
        try {
            $schema->install($this->output);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if (! $this->ensureSuperAdmin($superAdmin)) {
            return self::FAILURE;
        }

        $this->secureAdminPath($adminPath);

        foreach ($mfa->problems() as $problem) {
            $this->components->warn($problem);
        }

        $this->components->info('Add this line to the crontab of the site user:');
        $this->line($cron->line());

        return self::SUCCESS;
    }

    private function ensureSuperAdmin(FirstSuperAdmin $superAdmin): bool
    {
        if ($superAdmin->exists()) {
            $this->components->info('A super admin already exists; no new account was created.');

            return true;
        }

        $name = $this->value('name', 'Super admin name');
        $email = $this->value('email', 'Super admin e-mail');
        $password = $this->password();

        if ($name === null || $email === null || $password === null) {
            $this->components->error('Name, e-mail and password are required (without interaction: --name, --email and --password-env).');

            return false;
        }

        try {
            $superAdmin->create($name, $email, $password);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return false;
        }

        $this->components->info("Super admin {$email} created. Two-factor authentication is set up at first sign-in.");

        return true;
    }

    private function secureAdminPath(AdminPathChanger $adminPath): void
    {
        if (! $adminPath->isDefault()) {
            $this->components->info('The admin path is already custom; it was left unchanged.');

            return;
        }

        $path = $adminPath->randomize();
        $this->components->warn('New admin path, shown only once; store it in the password manager:');
        $this->line('/'.$path.'/');
    }

    private function value(string $option, string $question): ?string
    {
        $value = $this->option($option);

        if (! is_string($value) && $this->input->isInteractive()) {
            $value = $this->ask($question);
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function password(): ?string
    {
        $variable = $this->option('password-env');

        if (is_string($variable) && $variable !== '') {
            $value = Env::get($variable);

            return is_string($value) && $value !== '' ? $value : null;
        }

        if (! $this->input->isInteractive()) {
            return null;
        }

        $password = $this->secret('Super admin password');

        if (! is_string($password) || $password !== $this->secret('Repeat the password')) {
            $this->components->error('The passwords do not match.');

            return null;
        }

        return $password;
    }
}
