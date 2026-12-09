@extends('layouts.staff')
@section('title', $issue->reference_number)
@section('page_heading', $issue->title)
@section('page_description', $issue->reference_number.' - assigned work details')
@section('breadcrumbs')<li class="breadcrumb-item"><a href="{{ route('staff.issues.index') }}">Assigned Issues</a></li><li class="breadcrumb-item active" aria-current="page">{{ $issue->reference_number }}</li>@endsection
@section('page_actions')
    @can('updateAssignedWorkflow', $issue)
        <a class="btn btn-primary" href="{{ route('staff.issues.edit', $issue) }}">Update Work Status</a>
    @endcan
@endsection
@section('content')
<div class="row g-4">
    <div class="col-xl-8">
        <article class="app-card mb-4"><div class="app-card-header flex-wrap gap-2"><h2>Work details</h2><div class="d-flex gap-2"><x-status-badge :status="$issue->status" /><x-priority-badge :priority="$issue->priority" /></div></div><div class="app-card-body"><h3 class="h6">Description</h3><p class="description-copy">{{ $issue->description }}</p>@if($issue->attachments->isNotEmpty())<h3 class="h6 mt-4">Attachments</h3><x-attachment-gallery :attachments="$issue->attachments" />@endif</div></article>
        @if($issue->resolution_note)<section class="resolution-note mb-4" aria-labelledby="resolution-title"><h2 class="h6" id="resolution-title">Resolution Note</h2><p class="mb-0">{{ $issue->resolution_note }}</p></section>@endif
        <section class="app-card"><div class="app-card-header"><h2>Public Work History</h2></div><div class="app-card-body"><x-status-timeline :history="$statusHistory" /></div></section>
    </div>
    <div class="col-xl-4"><aside class="app-card position-sticky" style="top: 6rem;"><div class="app-card-header"><h2>Assignment information</h2></div><div class="app-card-body"><dl class="detail-list mb-0"><div class="detail-item"><dt>Priority (read-only)</dt><dd><x-priority-badge :priority="$issue->priority" /> <span class="small text-muted-cf d-block mt-1">Set by an administrator.</span></dd></div><div class="detail-item"><dt>Reporter</dt><dd>{{ $issue->reporter?->name }}</dd></div><div class="detail-item"><dt>Category</dt><dd>{{ $issue->category?->name }}</dd></div><div class="detail-item"><dt>Location</dt><dd>{{ $issue->location?->name }}</dd></div><div class="detail-item"><dt>Submitted</dt><dd>{{ $issue->created_at->format('M j, Y \a\t g:i A') }}</dd></div></dl></div></aside></div>
</div>
@endsection
