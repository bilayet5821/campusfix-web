<?php

namespace App\Policies;

use App\Enums\FeaturePermission;
use App\Models\Issue;
use App\Models\User;

class IssuePolicy
{
    public function view(User $user, Issue $issue): bool
    {
        if ($user->hasPermission(FeaturePermission::ViewAllIssues)) {
            return true;
        }

        if ($user->hasPermission(FeaturePermission::ViewAssignedIssues)) {
            return $issue->assigned_to === $user->id;
        }

        return $user->hasAnyPermission([FeaturePermission::ViewStudentPortal, FeaturePermission::CreateIssues])
            && $issue->reporter_id === $user->id;
    }

    public function updateAdmin(User $user, Issue $issue): bool
    {
        return $user->hasPermission(FeaturePermission::ViewAllIssues)
            && $user->hasAnyPermission([
                FeaturePermission::ManageIssueWorkflow,
                FeaturePermission::ManageIssuePriority,
                FeaturePermission::ManageIssueAssignment,
                FeaturePermission::ManageAdminNotes,
            ]);
    }

    public function updateAssignedWorkflow(User $user, Issue $issue): bool
    {
        return $user->hasPermission(FeaturePermission::UpdateAssignedIssues)
            && $issue->assigned_to === $user->id;
    }
}
