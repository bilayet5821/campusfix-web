<?php

namespace App\Console\Commands;

use App\Enums\FeaturePermission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateInitialAdmin extends Command
{
    protected $signature = 'campusfix:create-admin
                            {--name= : Administrator display name}
                            {--email= : Administrator email address}';

    protected $description = 'Interactively create the first CampusFix administrator';

    public function handle(): int
    {
        if (User::query()->admins()->exists()) {
            $this->components->error('An administrator already exists. Use the protected account-management screen instead.');

            return self::FAILURE;
        }

        $name = trim((string) ($this->option('name') ?: $this->ask('Administrator name')));
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Administrator email'))));
        $password = (string) $this->secret('Password (hidden)');
        $confirmation = (string) $this->secret('Confirm password (hidden)');

        $validator = Validator::make(
            [
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $confirmation,
            ],
            [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
                'password' => [
                    'required',
                    'confirmed',
                    Password::min(12)->mixedCase()->letters()->numbers()->symbols(),
                ],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        if (! $this->confirm("Create the initial administrator for {$email}?", false)) {
            $this->components->warn('No account was created.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($name, $email, $password): void {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'email_verified_at' => now(),
                'password' => $password,
                'role' => UserRole::Admin->value,
                'permissions' => FeaturePermission::defaultsForRole(UserRole::Admin),
                'is_active' => true,
            ]);
        });

        $this->components->info('Initial administrator created. The password was not printed or logged.');

        return self::SUCCESS;
    }
}
