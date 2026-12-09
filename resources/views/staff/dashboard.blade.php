@extends('layouts.staff')
@section('title', 'Staff Dashboard')
@section('page_heading', 'Assigned Work Dashboard')
@section('page_description', 'Track and update only the maintenance work assigned to you.')
@section('page_actions')<a class="btn btn-primary" href="{{ route('staff.issues.index') }}">View My Assigned Issues</a>@endsection
@section('content')
<div class="row g-3 mb-4">
    @foreach ([['Assigned Issues', $stats['total'], 'blue'], ['Pending Assigned Work', $stats['pending'], 'amber'], ['In Progress', $stats['in_progress'], 'teal'], ['Resolved Work', $stats['resolved'], 'green']] as [$label, $value, $tone])
        <div class="col-6 col-xl-3"><x-stat-card :label="$label" :value="$value" :tone="$tone" /></div>
    @endforeach
</div>
<div class="row g-4">
    <div class="col-xl-7"><section class="app-card h-100" aria-labelledby="assigned-work-title"><div class="app-card-header"><h2 id="assigned-work-title">Current Assigned Work</h2><a href="{{ route('staff.issues.index') }}">View all</a></div>@forelse($recentIssues as $issue)<div class="issue-card"><x-issue-card :issue="$issue" /><a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('staff.issues.show', $issue) }}">View Work Details</a></div>@empty<x-empty-state title="No assigned work" description="New assignments will appear here." />@endforelse</section></div>
    <div class="col-xl-5"><section class="app-card h-100" aria-labelledby="staff-activity-title"><div class="app-card-header"><h2 id="staff-activity-title">Relevant Recent Activity</h2></div><div class="app-card-body"><ul class="activity-list">@forelse($recentActivity as $entry)<li class="activity-item"><span class="activity-dot" aria-hidden="true"></span><div><strong>{{ $entry->title }}</strong><p>{{ $entry->issue?->reference_number }}@if($entry->note): {{ $entry->note }}@endif</p><time datetime="{{ $entry->created_at?->toIso8601String() }}">{{ $entry->created_at?->diffForHumans() }}</time></div></li>@empty<li class="text-muted-cf small">No recent work activity.</li>@endforelse</ul></div></section></div>
</div>
@endsection
