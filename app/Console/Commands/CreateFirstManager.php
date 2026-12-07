<?php
declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CreateFirstManager extends Command
{
    protected $signature = 'cms:create-first-manager';

    protected $description = 'Create the first CMS manager securely';

    public function handle(): int
    {
        $this->info('Create the first CMS manager');

        $name = trim((string) $this->ask('Full name'));
        $email = mb_strtolower(trim((string) $this->ask('Email address')));

        if ($name === '' || mb_strlen($name) > 160) {
            $this->error('Name is required and must not exceed 160 characters.');

            return self::FAILURE;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $this->error('Please enter a valid email address.');

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password (hidden)');
        $confirmation = (string) $this->secret('Confirm password');

        if (strlen($password) < 12) {
            $this->error('Password must contain at least 12 characters.');

            return self::FAILURE;
        }

        if (! hash_equals($password, $confirmation)) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password): void {
                // Lock the role row to serialize concurrent bootstrap attempts.
                $managerRole = Role::query()
                    ->where('normalized_name', mb_strtoupper(UserRole::OrganizationManager->value))
                    ->lockForUpdate()
                    ->first();

                if (! $managerRole) {
                    throw new \RuntimeException(
                        'OrganizationManager role is missing. Run php artisan db:seed first.'
                    );
                }

                // Only allow bootstrap while no manager exists.
                $existingManager = DB::table('user_roles')
                    ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                    ->where('roles.normalized_name', mb_strtoupper(UserRole::OrganizationManager->value))
                    ->exists();

                if ($existingManager) {
                    throw new \RuntimeException(
                        'A CMS manager already exists. First-manager creation is disabled.'
                    );
                }

                if (User::query()->where('email', $email)->exists()) {
                    throw new \RuntimeException('A user with this email already exists.');
                }

                $passwordHash = Hash::make($password);

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'user_name' => $email,
                    'normalized_user_name' => mb_strtoupper($email),
                    'password' => $passwordHash,
                    'password_hash' => $passwordHash,
                    'security_stamp' => (string) Str::uuid(),
                    'concurrency_stamp' => (string) Str::uuid(),
                    'email_confirmed' => false,
                    'role' => UserRole::OrganizationManager,
                    'is_active' => true,
                ]);

                $user->roles()->attach($managerRole->id);
            });
        } catch (\Throwable $exception) {
            report($exception);

            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('The first CMS manager was created successfully.');
        $this->line("Email: {$email}");
        $this->warn('Keep your password safe. It is not displayed or stored in this command.');

        return self::SUCCESS;
    }
}
