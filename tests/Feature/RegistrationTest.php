<?php

namespace Tests\Feature;

use App\Enums\FeaturePermission;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_offers_only_public_roles_and_active_departments(): void
    {
        $active = Department::factory()->create(['name' => 'Computer Science', 'is_active' => true]);
        $inactive = Department::factory()->create(['name' => 'Archived Department', 'is_active' => false]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Student')
            ->assertSee('Teacher')
            ->assertSee('Maintenance Staff')
            ->assertDontSee('value="admin"', false)
            ->assertSee($active->name)
            ->assertDontSee($inactive->name);
    }

    public function test_student_registration_is_unverified_but_approved_and_sends_verification_email(): void
    {
        Notification::fake();
        $department = Department::factory()->create();

        $this->post(route('register.store'), $this->payload($department, [
            'email' => 'STUDENT@EXAMPLE.EDU',
            'student_id' => 'CF-2026-1001',
        ]))->assertRedirect(route('verification.notice'));

        $student = User::query()->where('email', 'student@example.edu')->firstOrFail();

        $this->assertAuthenticatedAs($student);
        $this->assertSame(UserRole::Student->value, $student->role);
        $this->assertSame(RegistrationStatus::Approved, $student->registration_status);
        $this->assertSame(FeaturePermission::defaultsForRole(UserRole::Student), $student->permissions);
        $this->assertFalse($student->hasVerifiedEmail());
        $this->assertTrue(Hash::check('Secure!Campus2026', $student->password));
        Notification::assertSentTo($student, VerifyEmail::class);

        $this->get(route('student.dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_teacher_registration_cannot_mass_assign_privileges_or_approval(): void
    {
        Notification::fake();
        $department = Department::factory()->create();

        $payload = $this->payload($department, [
            'role' => UserRole::Teacher->value,
            'email' => 'teacher@example.edu',
            'student_id' => null,
            'permissions' => [FeaturePermission::ManageUsers->value],
            'registration_status' => RegistrationStatus::Approved->value,
            'is_active' => '0',
            'approved_by' => 999,
        ]);

        $this->post(route('register.store'), $payload)
            ->assertRedirect(route('verification.notice'));

        $teacher = User::query()->where('email', 'teacher@example.edu')->firstOrFail();

        $this->assertSame(RegistrationStatus::Pending, $teacher->registration_status);
        $this->assertSame([], $teacher->permissions);
        $this->assertTrue($teacher->is_active);
        $this->assertNull($teacher->approved_by);
        $this->assertFalse($teacher->hasPermission(FeaturePermission::ManageUsers));
    }

    public function test_public_registration_rejects_admin_role_and_invalid_or_duplicate_identity_data(): void
    {
        $department = Department::factory()->create();
        $existing = User::factory()->student()->create([
            'email' => 'existing@example.edu',
            'student_id' => 'CF-EXISTING',
        ]);

        $this->post(route('register.store'), $this->payload($department, [
            'role' => UserRole::Admin->value,
            'email' => 'attacker@example.edu',
        ]))->assertSessionHasErrors('role');

        $this->post(route('register.store'), $this->payload($department, [
            'email' => strtoupper($existing->email),
            'student_id' => $existing->student_id,
        ]))->assertSessionHasErrors(['email', 'student_id']);

        $this->post(route('register.store'), $this->payload($department, [
            'role' => UserRole::Staff->value,
            'email' => 'staff-with-id@example.edu',
            'student_id' => 'FORGED-ID',
        ]))->assertSessionHasErrors('student_id');

        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.edu']);
    }

    public function test_registration_endpoint_is_rate_limited(): void
    {
        $department = Department::factory()->create();
        $payload = $this->payload($department, [
            'role' => UserRole::Admin->value,
            'email' => 'rate-limit@example.edu',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('register.store'), $payload)->assertSessionHasErrors('role');
        }

        $this->post(route('register.store'), $payload)->assertTooManyRequests();
    }

    public function test_signed_email_verification_and_resend_are_secure(): void
    {
        Notification::fake();
        $student = User::factory()->student()->unverified()->create();

        $this->actingAs($student)
            ->post(route('verification.send'))
            ->assertSessionHas('status');
        $this->post(route('verification.send'))->assertSessionHas('status');
        $this->post(route('verification.send'))->assertSessionHas('status');
        $this->post(route('verification.send'))->assertTooManyRequests();
        Notification::assertSentToTimes($student, VerifyEmail::class, 3);

        $invalidUrl = route('verification.verify', [
            'id' => $student->id,
            'hash' => 'invalid-hash',
        ]);
        $this->get($invalidUrl)->assertForbidden();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $student->id, 'hash' => sha1($student->getEmailForVerification())]
        );

        $this->get($verificationUrl)->assertRedirect(route('student.dashboard'));
        $this->assertTrue($student->fresh()->hasVerifiedEmail());
    }

    public function test_verified_pending_teacher_is_blocked_until_admin_approval(): void
    {
        $teacher = User::factory()->teacher()->pending()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($teacher)
            ->get(route('student.dashboard'))
            ->assertRedirect(route('registration.status'));

        $this->actingAs($teacher)
            ->patch(route('admin.registrations.approve', $teacher))
            ->assertRedirect(route('registration.status'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($teacher->email);

        $this->actingAs($admin)
            ->patch(route('admin.registrations.approve', $teacher))
            ->assertSessionHas('success');

        $teacher->refresh();
        $this->assertSame(RegistrationStatus::Approved, $teacher->registration_status);
        $this->assertSame(FeaturePermission::defaultsForRole(UserRole::Teacher), $teacher->permissions);
        $this->assertSame($admin->id, $teacher->approved_by);
        $this->actingAs($teacher)->get(route('student.dashboard'))->assertOk();
    }

    public function test_rejection_revokes_access_and_cannot_be_replayed(): void
    {
        $staff = User::factory()->staff()->pending()->create([
            'email' => 'pending-staff@example.edu',
            'password' => 'Secure!Campus2026',
        ]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch(route('admin.registrations.reject', $staff))
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame(RegistrationStatus::Rejected, $staff->registration_status);
        $this->assertFalse($staff->is_active);
        $this->assertSame([], $staff->permissions);
        $this->assertSame($admin->id, $staff->rejected_by);

        $this->actingAs($staff)
            ->get(route('staff.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post(route('login.store'), [
            'email' => $staff->email,
            'password' => 'Secure!Campus2026',
        ])->assertSessionHasErrors('email');

        $this->actingAs($admin)
            ->patch(route('admin.registrations.approve', $staff))
            ->assertUnprocessable();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(Department $department, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Campus User',
            'email' => 'user@example.edu',
            'role' => UserRole::Student->value,
            'department_id' => $department->id,
            'student_id' => 'CF-2026-0001',
            'phone' => '+8801700000000',
            'password' => 'Secure!Campus2026',
            'password_confirmation' => 'Secure!Campus2026',
            'terms' => '1',
        ], $overrides);
    }
}
