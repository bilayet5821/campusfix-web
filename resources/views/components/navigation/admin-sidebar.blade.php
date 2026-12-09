@props(['admin' => null, 'mobile' => false])

@php
    $preview = request()->routeIs('preview.*');
    $authUser = !$preview && auth()->check() ? auth()->user() : null;

    $canAdminDashboard = $preview || ($authUser?->hasPermission('view_admin_dashboard') ?? false);
    $canManageIssues = $preview || ($authUser?->hasPermission('view_all_issues') ?? false);
    $canManageLocations = !$preview && ($authUser?->hasPermission('manage_locations') ?? false);
    $canManageUsers = !$preview && ($authUser?->hasPermission('manage_users') ?? false);
    $canStudentPortal = !$preview && ($authUser?->hasPermission('view_student_portal') ?? false);
    $canCreateIssues = !$preview && ($authUser?->hasPermission('create_issues') ?? false);

    $dashboardUrl = $preview ? route('preview.admin.dashboard') : (Route::has('admin.dashboard') ? route('admin.dashboard') : '#');
    $issuesUrl = $preview ? route('preview.admin.issues.index') : (Route::has('admin.issues.index') ? route('admin.issues.index') : '#');
    $locationsUrl = Route::has('admin.locations.index') ? route('admin.locations.index') : null;
    $usersUrl = Route::has('admin.users.index') ? route('admin.users.index') : null;
    $registrationsUrl = Route::has('admin.registrations.index') ? route('admin.registrations.index') : null;

    $name = data_get($admin, 'name', 'Administrator');
    $email = data_get($admin, 'email', 'Admin account');
    $initials = collect(explode(' ', $name))->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->join('');
@endphp

<div class="d-flex flex-column h-100">
    @unless ($mobile)<x-brand light />@endunless
    <p class="student-sidebar-label">Administration</p>
    <nav class="student-nav" aria-label="Admin navigation">
        @if ($canAdminDashboard)
            <a data-sidebar-link class="student-nav-link {{ request()->routeIs('admin.dashboard', 'preview.admin.dashboard') ? 'active' : '' }}" href="{{ $dashboardUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4zM14 20h6V11h-6zM4 20h6v-3H4zM14 7h6V4h-6z"/></svg>
                Dashboard
            </a>
        @endif

        @if ($canManageIssues)
            <a data-sidebar-link class="student-nav-link {{ request()->routeIs('admin.issues.*', 'preview.admin.issues.*') ? 'active' : '' }}" href="{{ $issuesUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 4h14v16H5zM8 9h8M8 13h8M8 17h5"/></svg>
                Issue Management
            </a>
        @endif

        @if ($canManageLocations && $locationsUrl)
            <a data-sidebar-link class="student-nav-link {{ request()->routeIs('admin.locations.*', 'admin.buildings.*') ? 'active' : '' }}" href="{{ $locationsUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                Buildings &amp; Rooms
            </a>
        @endif

        @if ($canManageUsers && $usersUrl)
            <a data-sidebar-link class="student-nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ $usersUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Users &amp; Access
            </a>
        @endif

        @if ($canManageUsers && $registrationsUrl)
            <a data-sidebar-link class="student-nav-link {{ request()->routeIs('admin.registrations.*') ? 'active' : '' }}" href="{{ $registrationsUrl }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 11 2 2 4-4"/></svg>
                Registration Approvals
            </a>
        @endif

        @if ($canStudentPortal && Route::has('student.dashboard'))
            <a data-sidebar-link class="student-nav-link" href="{{ route('student.dashboard') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 12h18M12 5l7 7-7 7"/></svg>
                Student Portal
            </a>
        @elseif ($canCreateIssues && Route::has('student.issues.create'))
            <a data-sidebar-link class="student-nav-link" href="{{ route('student.issues.create') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Report Issue
            </a>
        @endif
    </nav>

    <div class="sidebar-profile">
        <span class="profile-avatar">{{ $initials ?: 'AD' }}</span>
        <span class="min-w-0"><strong class="text-truncate">{{ $name }}</strong><small class="text-truncate">{{ $email }}</small></span>
    </div>

    @if (Route::has('logout') && !$preview)
        <form action="{{ route('logout') }}" method="POST" class="mt-2 px-2">@csrf<button class="student-nav-link border-0 bg-transparent w-100" type="submit">Log out</button></form>
    @else
        <span class="student-nav-link mt-2 opacity-50" aria-disabled="true">Log out <span class="soon-badge">Soon</span></span>
    @endif
</div>
