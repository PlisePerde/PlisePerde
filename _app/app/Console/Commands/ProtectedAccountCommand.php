<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Operations\ProtectedAccount;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('admin:protected-account {email : E-mail address of the maintenance account} {--name= : Name shown in the audit trail}')]
#[Description('Create or renew the protected maintenance account of the developer; the password is asked for and never echoed')]
final class ProtectedAccountCommand extends Command
{
    public function handle(ProtectedAccount $accounts): int
    {
        $email = (string) $this->argument('email');

        try {
            $accounts->set((string) ($this->option('name') ?: $email), $email, (string) $this->secret('Password'));
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info('The protected account is ready; it sets up its second factor at the first sign-in.');

        return self::SUCCESS;
    }
}
