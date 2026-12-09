<?php

namespace App\Enums;

enum FeaturePermission: string
{
    case ViewStudentPortal = 'view_student_portal';
    case CreateIssues = 'create_issues';
    case ViewAdminDashboard = 'view_admin_dashboard';
    case ViewAllIssues = 'view_all_issues';
    case ManageIssueWorkflow = 'manage_issue_workflow';
    case ManageIssuePriority = 'manage_issue_priority';
    case ManageIssueAssignment = 'manage_issue_assignment';
    case ManageAdminNotes = 'manage_admin_notes';
    case ViewAssignedIssues = 'view_assigned_issues';
    case UpdateAssignedIssues = 'update_assigned_issues';
    case ManageLocations = 'manage_locations';
    case ManageUsers = 'manage_users';

    /** Legacy database value; never offered as a new grant. */
    case ManageIssues = 'manage_issues';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return list<self> */
    public static function configurable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission): bool => $permission !== self::ManageIssues));
    }

    public function label(): string
    {
        return match ($this) {
            self::ViewStudentPortal => 'Reporter Portal & Own Reports',
            self::CreateIssues => 'Report New Issues',
            self::ViewAdminDashboard => 'Administrator Dashboard & Analytics',
            self::ViewAllIssues => 'View All Issue Reports',
            self::ManageIssueWorkflow => 'Manage Issue Workflow',
            self::ManageIssuePriority => 'Manage Issue Priority',
            self::ManageIssueAssignment => 'Assign Maintenance Work',
            self::ManageAdminNotes => 'Manage Private Administrator Notes',
            self::ViewAssignedIssues => 'View Assigned Work',
            self::UpdateAssignedIssues => 'Update Assigned Work',
            self::ManageLocations => 'Manage Buildings & Rooms',
            self::ManageUsers => 'Manage Users & Access',
            self::ManageIssues => 'Legacy Issue Management',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ViewStudentPortal => 'Access the reporter dashboard and track only the account owner\'s reports.',
            self::CreateIssues => 'Submit new campus issue reports with permitted images.',
            self::ViewAdminDashboard => 'View campus-wide operational metrics and activity.',
            self::ViewAllIssues => 'View all campus issue reports and their administrative details.',
            self::ManageIssueWorkflow => 'Review reports and perform administrator status transitions.',
            self::ManageIssuePriority => 'Set or change issue priority after submission.',
            self::ManageIssueAssignment => 'Assign, reassign, or remove maintenance staff.',
            self::ManageAdminNotes => 'Read and edit private notes that reporters and staff cannot see.',
            self::ViewAssignedIssues => 'View only work assigned to this maintenance account.',
            self::UpdateAssignedIssues => 'Add work updates and use the restricted staff status workflow.',
            self::ManageLocations => 'Add and manage campus buildings and rooms.',
            self::ManageUsers => 'Create accounts and manage role-appropriate feature access.',
            self::ManageIssues => 'Compatibility value for accounts created before CampusFix V2.0.',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::ViewStudentPortal, self::CreateIssues => 'Reporter Features',
            self::ViewAssignedIssues, self::UpdateAssignedIssues => 'Maintenance Staff Features',
            default => 'Administrator Features',
        };
    }

    /** @return list<string> */
    public static function allowedForRole(UserRole|string $role): array
    {
        $resolved = $role instanceof UserRole ? $role : UserRole::tryFrom($role);

        return match ($resolved) {
            UserRole::Student, UserRole::Teacher => [self::ViewStudentPortal->value, self::CreateIssues->value],
            UserRole::Staff => [self::ViewAssignedIssues->value, self::UpdateAssignedIssues->value],
            UserRole::Admin => [
                self::ViewAdminDashboard->value,
                self::ViewAllIssues->value,
                self::ManageIssueWorkflow->value,
                self::ManageIssuePriority->value,
                self::ManageIssueAssignment->value,
                self::ManageAdminNotes->value,
                self::ManageLocations->value,
                self::ManageUsers->value,
            ],
            null => [],
        };
    }

    /** @return list<string> */
    public static function defaultsForRole(UserRole|string $role): array
    {
        return self::allowedForRole($role);
    }

    /** @return array<string, list<string>> */
    public static function defaultsMap(): array
    {
        $map = [];
        foreach (UserRole::cases() as $role) {
            $map[$role->value] = self::defaultsForRole($role);
        }

        return $map;
    }

    /** @return array<string, list<string>> */
    public static function rolesMap(): array
    {
        $map = [];
        foreach (self::configurable() as $permission) {
            $map[$permission->value] = array_values(array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => in_array($permission->value, self::allowedForRole($role), true))
            ));
        }

        return $map;
    }

    /** @return list<string> */
    public static function legacyGrantsForRole(UserRole|string $role): array
    {
        $resolved = $role instanceof UserRole ? $role : UserRole::tryFrom($role);

        return match ($resolved) {
            UserRole::Admin => [
                self::ViewAllIssues->value,
                self::ManageIssueWorkflow->value,
                self::ManageIssuePriority->value,
                self::ManageIssueAssignment->value,
                self::ManageAdminNotes->value,
            ],
            UserRole::Staff => [self::ViewAssignedIssues->value, self::UpdateAssignedIssues->value],
            default => [],
        };
    }
}
