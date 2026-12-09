<?php

namespace Tests\Feature;

use App\Enums\FeaturePermission;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StaffIssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_dashboard_and_list_are_scoped_to_current_assignments(): void
    {
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $assigned = Issue::factory()->create(['assigned_to' => $staff->id, 'title' => 'Assigned electrical repair']);
        $unrelated = Issue::factory()->create(['assigned_to' => $otherStaff->id, 'title' => 'Private unrelated repair']);

        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee($assigned->title)
            ->assertDontSee($unrelated->title)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 1);

        $this->actingAs($staff)->get(route('staff.issues.index', ['search' => 'repair']))
            ->assertOk()
            ->assertSee($assigned->reference_number)
            ->assertDontSee($unrelated->reference_number);

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.issues.index'))->assertForbidden();
    }

    public function test_staff_can_view_only_assigned_details_and_attachments_without_admin_notes(): void
    {
        Storage::fake('local');
        $staff = User::factory()->staff()->create();
        $otherStaff = User::factory()->staff()->create();
        $assigned = Issue::factory()->create([
            'assigned_to' => $staff->id,
            'admin_note' => 'PRIVATE ADMIN ONLY',
        ]);
        $unrelated = Issue::factory()->create(['assigned_to' => $otherStaff->id]);
        Storage::disk('local')->put("issues/{$assigned->id}/evidence.jpg", 'image-bytes');
        $attachment = $assigned->attachments()->create([
            'uploaded_by' => $assigned->reporter_id,
            'original_name' => 'evidence.jpg',
            'disk' => 'local',
            'file_path' => "issues/{$assigned->id}/evidence.jpg",
            'mime_type' => 'image/jpeg',
            'size' => 11,
        ]);

        $this->actingAs($staff)->get(route('staff.issues.show', $assigned))
            ->assertOk()
            ->assertSee('Priority (read-only)')
            ->assertDontSee('PRIVATE ADMIN ONLY');
        $this->actingAs($staff)->get(route('attachments.show', $attachment))->assertOk();
        $this->actingAs($staff)->get(route('staff.issues.show', $unrelated))->assertForbidden();
    }

    public function test_staff_workflow_is_atomic_and_protected_fields_are_rejected(): void
    {
        $staff = User::factory()->staff()->create();
        $issue = Issue::factory()->create([
            'assigned_to' => $staff->id,
            'status' => IssueStatus::UnderReview->value,
            'priority' => IssuePriority::High->value,
            'admin_note' => 'Private note',
        ]);
        $original = $issue->only(['status', 'priority', 'assigned_to', 'reporter_id', 'category_id', 'location_id', 'title', 'description', 'admin_note']);

        $this->actingAs($staff)->patch(route('staff.issues.update', $issue), [
            'status' => IssueStatus::InProgress->value,
            'work_note' => 'Started diagnostics.',
            'priority' => IssuePriority::Urgent->value,
            'assigned_to' => null,
            'admin_note' => 'tampered',
            'title' => 'tampered',
        ])->assertSessionHasErrors(['priority', 'assigned_to', 'admin_note', 'title']);

        $issue->refresh();
        foreach ($original as $field => $value) {
            $this->assertSame($value, $issue->{$field});
        }
        $this->assertDatabaseCount('issue_status_histories', 0);

        $this->actingAs($staff)->patch(route('staff.issues.update', $issue), [
            'status' => IssueStatus::InProgress->value,
            'work_note' => 'Started diagnostics and isolated the faulty circuit.',
        ])->assertRedirect(route('staff.issues.show', $issue));

        $issue->refresh();
        $this->assertSame(IssueStatus::InProgress->value, $issue->status);
        $this->assertSame(IssuePriority::High->value, $issue->priority);
        $this->assertDatabaseHas('issue_status_histories', [
            'issue_id' => $issue->id,
            'actor_id' => $staff->id,
            'is_public' => true,
        ]);

        $this->actingAs($staff)->patch(route('staff.issues.update', $issue), [
            'status' => IssueStatus::Resolved->value,
            'work_note' => 'Replaced the breaker and completed a load test.',
        ])->assertRedirect(route('staff.issues.show', $issue));

        $issue->refresh();
        $this->assertSame(IssueStatus::Resolved->value, $issue->status);
        $this->assertSame('Replaced the breaker and completed a load test.', $issue->resolution_note);
        $this->assertNotNull($issue->resolved_at);

        $this->actingAs($staff)->patch(route('staff.issues.update', $issue), [
            'status' => IssueStatus::Closed->value,
            'work_note' => 'Trying to close directly.',
        ])->assertSessionHasErrors('status');
        $this->assertSame(IssueStatus::Resolved->value, $issue->fresh()->status);
    }

    public function test_submitted_assignment_waits_for_admin_review_and_disables_staff_update_form(): void
    {
        $staff = User::factory()->staff()->create();
        $issue = Issue::factory()->create([
            'assigned_to' => $staff->id,
            'status' => IssueStatus::Submitted->value,
        ]);

        $this->actingAs($staff)
            ->get(route('staff.issues.edit', $issue))
            ->assertOk()
            ->assertSee('Awaiting administrator review')
            ->assertSee('No staff status update is available yet.')
            ->assertSee('data-work-update-disabled="true"', false)
            ->assertSee('<fieldset class="border-0 m-0 p-0" disabled', false)
            ->assertDontSee('id="status"', false);

        $this->actingAs($staff)
            ->patch(route('staff.issues.update', $issue), [
                'status' => IssueStatus::InProgress->value,
                'work_note' => 'Attempted before administrator review.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(IssueStatus::Submitted->value, $issue->fresh()->status);
        $this->assertDatabaseCount('issue_status_histories', 0);
    }

    public function test_staff_loses_access_immediately_after_reassignment(): void
    {
        $staff = User::factory()->staff()->create();
        $replacement = User::factory()->staff()->create();
        $issue = Issue::factory()->create([
            'assigned_to' => $staff->id,
            'status' => IssueStatus::UnderReview->value,
        ]);

        $this->actingAs($staff)->get(route('staff.issues.edit', $issue))->assertOk();
        $issue->update(['assigned_to' => $replacement->id]);

        $this->actingAs($staff)->get(route('staff.issues.show', $issue))->assertForbidden();
        $this->actingAs($staff)->patch(route('staff.issues.update', $issue), [
            'status' => IssueStatus::InProgress->value,
            'work_note' => 'Unauthorized stale form submission.',
        ])->assertForbidden();
        $this->assertSame(IssueStatus::UnderReview->value, $issue->fresh()->status);
    }

    public function test_manipulated_permission_arrays_cannot_expand_staff_role(): void
    {
        $staff = User::factory()->staff()->withPermissions(array_merge(
            FeaturePermission::defaultsForRole('staff'),
            [
                FeaturePermission::ViewAdminDashboard->value,
                FeaturePermission::ViewAllIssues->value,
                FeaturePermission::ManageIssuePriority->value,
                FeaturePermission::ManageIssueAssignment->value,
                FeaturePermission::ManageAdminNotes->value,
                FeaturePermission::ManageLocations->value,
                FeaturePermission::ManageUsers->value,
            ]
        ))->create();

        foreach ([
            FeaturePermission::ViewAdminDashboard,
            FeaturePermission::ViewAllIssues,
            FeaturePermission::ManageIssuePriority,
            FeaturePermission::ManageIssueAssignment,
            FeaturePermission::ManageAdminNotes,
            FeaturePermission::ManageLocations,
            FeaturePermission::ManageUsers,
        ] as $permission) {
            $this->assertFalse($staff->hasPermission($permission));
        }

        $this->actingAs($staff)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.locations.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.users.index'))->assertForbidden();
    }
}
