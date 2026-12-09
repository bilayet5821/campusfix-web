@props(['staff', 'mobile' => false])
@php
    $initials = collect(explode(' ', $staff->name))->filter()->take(2)->map(fn ($part) => strtoupper(substr($part, 0, 1)))->join('');
@endphp
<div class="d-flex flex-column h-100">
    @unless ($mobile)<x-brand light />@endunless
    <p class="student-sidebar-label">Assigned Work</p>
    <nav class="student-nav" aria-label="Maintenance staff navigation">
        <a data-sidebar-link class="student-nav-link {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}" href="{{ route('staff.dashboard') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4zM14 20h6V11h-6zM4 20h6v-3H4zM14 7h6V4h-6z"/></svg>Dashboard</a>
        @if ($staff->hasPermission('view_assigned_issues'))<a data-sidebar-link class="student-nav-link {{ request()->routeIs('staff.issues.*') ? 'active' : '' }}" href="{{ route('staff.issues.index') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 4h14v16H5zM8 9h8M8 13h8M8 17h5"/></svg>My Assigned Issues</a>@endif
    </nav>
    <div class="sidebar-profile"><span class="profile-avatar">{{ $initials ?: 'MS' }}</span><span class="min-w-0"><strong class="text-truncate">{{ $staff->name }}</strong><small class="text-truncate">Maintenance Staff</small></span></div>
    <form action="{{ route('logout') }}" method="POST" class="mt-2 px-2">@csrf<button class="student-nav-link border-0 bg-transparent w-100" type="submit">Log out</button></form>
</div>
