<?php

namespace Tests\Feature;

use App\Enums\FeaturePermission;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_with_manage_users_can_manage_accounts(): void
    {
        $target = User::factory()->student()->create();
        $attackers = [
            User::factory()->student()->withPermissions(FeaturePermission::values())->create(),
            User::factory()->teacher()->withPermissions(FeaturePermission::values())->create(),
            User::factory()->staff()->withPermissions(FeaturePermission::values())->create(),
        ];

        foreach ($attackers as $attacker) {
            $this->assertFalse($attacker->hasPermission(FeaturePermission::ManageUsers));
            $this->actingAs($attacker)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($attacker)->patch(route('admin.users.update', $target), [
                'name' => 'Compromised',
                'role' => UserRole::Admin->value,
                'email' => $target->email,
                'is_active' => '1',
                'permissions' => FeaturePermission::values(),
            ])->assertForbidden();
        }

        $this->assertNotSame('Compromised', $target->fresh()->name);
    }

    public function test_role_permission_ceilings_reject_privilege_escalation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Lab Monitor',
            'role' => UserRole::Student->value,
            'email' => 'monitor@campusfix.edu',
            'student_id' => '221-15-8801',
            'password' => 'MonitorPass123!',
            'password_confirmation' => 'MonitorPass123!',
            'is_active' => '1',
            'permissions' => [FeaturePermission::ViewStudentPortal->value, FeaturePermission::ManageLocations->value],
        ])->assertSessionHasErrors('permissions');

        $teacher = User::factory()->teacher()->withPermissions([
            FeaturePermission::ViewStudentPortal->value,
            FeaturePermission::ViewAllIssues->value,
            FeaturePermission::ManageUsers->value,
        ])->create();

        $this->assertFalse($teacher->hasPermission(FeaturePermission::ViewAllIssues));
        $this->assertFalse($teacher->hasPermission(FeaturePermission::ManageUsers));
        $this->actingAs($teacher)->get(route('admin.issues.index'))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_can_create_role_appropriate_staff_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Campus Electrician',
            'role' => UserRole::Staff->value,
            'email' => 'electrician@campusfix.edu',
            'password' => 'StaffPass123!',
            'password_confirmation' => 'StaffPass123!',
            'is_active' => '1',
            'permissions' => FeaturePermission::defaultsForRole(UserRole::Staff),
        ])->assertRedirect(route('admin.users.index'));

        $staff = User::where('email', 'electrician@campusfix.edu')->firstOrFail();
        $this->assertSame('staff.dashboard', $staff->dashboardRouteName());
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.issues.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.locations.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_can_restrict_or_revoke_reporter_features(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();
        $issue = Issue::factory()->create(['reporter_id' => $student->id]);

        $this->actingAs($admin)->patch(route('admin.users.update', $student), [
            'name' => $student->name,
            'role' => UserRole::Student->value,
            'email' => $student->email,
            'student_id' => $student->student_id,
            'department_id' => $student->department_id,
            'is_active' => '1',
            'permissions' => [FeaturePermission::ViewStudentPortal->value],
        ])->assertRedirect(route('admin.users.index'));

        $this->actingAs($student->fresh())->get(route('student.issues.show', $issue))->assertOk();
        $this->actingAs($student->fresh())->get(route('student.issues.create'))->assertForbidden();

        $this->actingAs($admin)->patch(route('admin.users.update', $student), [
            'name' => $student->name,
            'role' => UserRole::Student->value,
            'email' => $student->email,
            'student_id' => $student->student_id,
            'department_id' => $student->department_id,
            'is_active' => '1',
            'permissions' => [],
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame([], $student->fresh()->permissions);
        $this->actingAs($student->fresh())->get(route('student.dashboard'))->assertForbidden();
    }

    public function test_self_lockout_and_last_usable_administrator_are_protected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'role' => UserRole::Student->value,
            'email' => $admin->email,
            'student_id' => 'ADMIN-AS-STUDENT',
            'is_active' => '0',
            'permissions' => [],
        ])->assertSessionHasErrors(['role', 'is_active', 'permissions']);

        $admin->refresh();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasPermission(FeaturePermission::ManageUsers));
    }

    public function test_account_validation_preserves_password_and_requires_student_id(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['password' => 'OriginalPass123!']);
        $originalHash = $student->password;

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Missing ID Student',
            'role' => UserRole::Student->value,
            'email' => 'missingid@campusfix.edu',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'permissions' => FeaturePermission::defaultsForRole(UserRole::Student),
        ])->assertSessionHasErrors('student_id');

        $this->actingAs($admin)->patch(route('admin.users.update', $student), [
            'name' => 'Updated Student',
            'role' => UserRole::Student->value,
            'email' => $student->email,
            'student_id' => $student->student_id,
            'department_id' => $student->department_id,
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
            'permissions' => FeaturePermission::defaultsForRole(UserRole::Student),
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame($originalHash, $student->fresh()->password);
    }

    public function test_teacher_is_a_reporter_and_can_only_track_own_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $department = Department::factory()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Prof. Rahman',
            'role' => UserRole::Teacher->value,
            'email' => 'rahman@campusfix.edu',
            'department_id' => $department->id,
            'password' => 'TeacherPass123!',
            'password_confirmation' => 'TeacherPass123!',
            'is_active' => '1',
            'permissions' => FeaturePermission::defaultsForRole(UserRole::Teacher),
        ])->assertRedirect(route('admin.users.index'));

        $teacher = User::where('email', 'rahman@campusfix.edu')->firstOrFail();
        $own = Issue::factory()->create(['reporter_id' => $teacher->id]);
        $other = Issue::factory()->create();

        $this->actingAs($teacher)->get(route('student.dashboard'))->assertOk()->assertSee('Teacher Portal');
        $this->actingAs($teacher)->get(route('student.issues.create'))->assertOk();
        $this->actingAs($teacher)->get(route('student.issues.show', $own))->assertOk();
        $this->actingAs($teacher)->get(route('student.issues.show', $other))->assertForbidden();
        $this->actingAs($teacher)->get(route('admin.issues.index'))->assertForbidden();
    }
}
