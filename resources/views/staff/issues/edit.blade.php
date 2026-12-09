@extends('layouts.staff')

@section('title', 'Update '.$issue->reference_number)
@section('page_heading', 'Update Work Status')
@section('page_description', $issue->reference_number.' - '.$issue->title)

@section('breadcrumbs')
    <li class="breadcrumb-item"><a href="{{ route('staff.issues.index') }}">Assigned Issues</a></li>
    <li class="breadcrumb-item"><a href="{{ route('staff.issues.show', $issue) }}">{{ $issue->reference_number }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">Update</li>
@endsection

@php($canUpdateWork = $allowedStatuses->isNotEmpty())

@section('content')
    @unless ($canUpdateWork)
        <x-alert type="info" title="Awaiting administrator review">
            An administrator must move this issue to Under Review before maintenance work can begin. No staff status update is available yet.
        </x-alert>
    @endunless

    <div class="row g-4">
        <div class="col-xl-8">
            <form
                class="app-card"
                action="{{ route('staff.issues.update', $issue) }}"
                method="POST"
                data-validate
                data-work-update-disabled="{{ $canUpdateWork ? 'false' : 'true' }}"
                @unless($canUpdateWork) aria-disabled="true" @endunless
                novalidate
            >
                @csrf
                @method('PATCH')

                <fieldset class="border-0 m-0 p-0" @disabled(! $canUpdateWork)>
                    <div class="report-form-section">
                        <h2 class="h5 mb-4">Progress Update</h2>

                        <div class="mb-3">
                            @if ($canUpdateWork)
                                <label class="form-label" for="status">Work status <span class="required-mark">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                    @foreach ($allowedStatuses as $status)
                                        <option value="{{ $status->value }}" @selected(old('status', $issue->status) === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                <x-form-error field="status" />
                                <div class="form-hint mt-1">Staff may start assigned work or mark in-progress work as resolved. Closing and rejecting require administrator review.</div>
                            @else
                                <span class="form-label d-block">Current work status</span>
                                <div class="form-control bg-light" aria-label="Current work status: {{ \App\Enums\IssueStatus::tryFrom($issue->status)?->label() ?? ucfirst($issue->status) }}">
                                    {{ \App\Enums\IssueStatus::tryFrom($issue->status)?->label() ?? ucfirst($issue->status) }}
                                </div>
                                <div class="form-hint mt-1">Status controls become available after administrator review.</div>
                            @endif
                        </div>

                        <div>
                            <label class="form-label" for="work_note">Work or resolution note @if($canUpdateWork)<span class="required-mark">*</span>@endif</label>
                            <textarea class="form-control @error('work_note') is-invalid @enderror" id="work_note" name="work_note" rows="5" maxlength="2000" @required($canUpdateWork)>{{ old('work_note') }}</textarea>
                            <x-form-error field="work_note" />
                            <div class="form-hint mt-1">This update is visible to the reporter. Do not include private or sensitive information.</div>
                        </div>

                        <div class="form-sticky-actions d-flex justify-content-end gap-2">
                            <a class="btn btn-outline-primary" href="{{ route('staff.issues.show', $issue) }}">{{ $canUpdateWork ? 'Cancel' : 'Return to Issue' }}</a>
                            <button class="btn btn-primary" type="submit" @disabled(! $canUpdateWork)>Save Work Update</button>
                        </div>
                    </div>
                </fieldset>
            </form>
        </div>

        <div class="col-xl-4">
            <aside class="management-summary position-sticky" style="top: 6rem;">
                <h2 class="mb-3">Assigned work summary</h2>
                <dl class="detail-list mb-0">
                    <div class="detail-item"><dt>Current status</dt><dd><x-status-badge :status="$issue->status" /></dd></div>
                    <div class="detail-item"><dt>Priority (read-only)</dt><dd><x-priority-badge :priority="$issue->priority" /></dd></div>
                    <div class="detail-item"><dt>Reporter</dt><dd>{{ $issue->reporter?->name }}</dd></div>
                    <div class="detail-item"><dt>Category</dt><dd>{{ $issue->category?->name }}</dd></div>
                    <div class="detail-item"><dt>Location</dt><dd>{{ $issue->location?->name }}</dd></div>
                </dl>
            </aside>
        </div>
    </div>
@endsection
