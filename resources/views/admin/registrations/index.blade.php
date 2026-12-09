@extends('layouts.admin')

@section('title', 'Pending Registrations')
@section('page_heading', 'Pending Registrations')
@section('page_description', 'Review Teacher and Maintenance Staff identity details before enabling role permissions.')
@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
    <li class="breadcrumb-item active" aria-current="page">Pending Registrations</li>
@endsection

@section('content')
    @if (session('success'))<x-alert type="success" dismissible>{{ session('success') }}</x-alert>@endif

    <section class="app-card overflow-hidden" aria-labelledby="pending-registration-title">
        <div class="app-card-header">
            <h2 id="pending-registration-title">Approval queue</h2>
            <span class="small text-muted-cf">{{ $registrations->total() }} pending</span>
        </div>

        @if ($registrations->isEmpty())
            <x-empty-state title="No pending registrations" description="New Teacher and Maintenance Staff requests will appear here." />
        @else
            <div class="table-responsive">
                <table class="table table-hover table-issues mb-0">
                    <thead><tr><th>User</th><th>Requested role</th><th>Department</th><th>Submitted</th><th class="text-end">Decision</th></tr></thead>
                    <tbody>
                        @foreach ($registrations as $registration)
                            <tr>
                                <td><strong class="d-block">{{ $registration->name }}</strong><small class="text-muted-cf">{{ $registration->email }}@if($registration->phone) · {{ $registration->phone }}@endif</small></td>
                                <td><span class="badge text-bg-info text-dark">{{ $registration->roleLabel() }}</span></td>
                                <td>{{ $registration->department?->name ?? '—' }}</td>
                                <td><time datetime="{{ $registration->created_at->toIso8601String() }}">{{ $registration->created_at->diffForHumans() }}</time></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <form method="POST" action="{{ route('admin.registrations.approve', $registration) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-primary" type="submit">Approve</button></form>
                                        <form method="POST" action="{{ route('admin.registrations.reject', $registration) }}" onsubmit="return confirm('Reject this registration and deactivate the account?')">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <x-pagination :paginator="$registrations" />
@endsection
