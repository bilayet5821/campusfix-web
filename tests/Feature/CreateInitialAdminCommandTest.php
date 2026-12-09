<?php

namespace Tests\Feature;

use App\Enums\FeaturePermission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateInitialAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_first_admin_with_an_interactively_supplied_password(): void
    {
        $this->artisan('campusfix:create-admin', [
            '--name' => 'Production Administrator',
            '--email' => 'ADMIN@example.edu',
        ])
            ->expectsQuestion('Password (hidden)', 'Secure!CampusFix2026')
            ->expectsQuestion('Confirm password (hidden)', 'Secure!CampusFix2026')
            ->expectsConfirmation('Create the initial administrator for admin@example.edu?', 'yes')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@example.edu')->firstOrFail();

        $this->assertSame(UserRole::Admin->value, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertSame(
            FeaturePermission::defaultsForRole(UserRole::Admin),
            $admin->permissions
        );
        $this->assertNotSame('Secure!CampusFix2026', $admin->password);
    }

    public function test_it_refuses_to_create_another_admin(): void
    {
        User::factory()->create([
            'role' => UserRole::Admin->value,
            'permissions' => FeaturePermission::defaultsForRole(UserRole::Admin),
            'is_active' => true,
        ]);

        $this->artisan('campusfix:create-admin', [
            '--name' => 'Second Administrator',
            '--email' => 'second@example.edu',
        ])->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'second@example.edu']);
    }
}
