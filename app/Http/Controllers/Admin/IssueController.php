<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeaturePermission;
use App\Enums\IssueStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FilterAdminIssuesRequest;
use App\Http\Requests\Admin\UpdateIssueRequest;
use App\Models\Category;
use App\Models\Issue;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function index(FilterAdminIssuesRequest $request): View
    {
        $admin = $request->user();
        $filters = $request->validated();
        $categories = Category::active()->orderBy('name')->get();
        $issues = Issue::query()
            ->with(['category', 'location', 'reporter', 'assignee'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.issues.index', compact('admin', 'issues', 'filters', 'categories'));
    }

    public function show(Request $request, Issue $issue): View
    {
        Gate::authorize('view', $issue);
        $admin = $request->user();
        $issue->load(['category', 'location', 'reporter', 'assignee', 'attachments', 'statusHistories.actor']);
        if (! $admin->hasPermission(FeaturePermission::ManageAdminNotes)) {
            unset($issue->admin_note);
            $statusHistory = $issue->statusHistories()->publiclyVisible()->with('actor:id,name')->get()
                ->each(fn ($history) => $history->setAttribute('note', $history->publicNoteFor($issue)));
        } else {
            $statusHistory = $issue->statusHistories;
        }

        return view('admin.issues.show', compact('admin', 'issue', 'statusHistory'));
    }

    public function edit(Request $request, Issue $issue): View
    {
        Gate::authorize('updateAdmin', $issue);
        $admin = $request->user();
        $issue->load(['category', 'location', 'reporter', 'assignee']);
        $assignees = User::assignable()->orderBy('name')->get(['id', 'name', 'email', 'role']);

        return view('admin.issues.edit', compact('admin', 'issue', 'assignees'));
    }

    public function update(UpdateIssueRequest $request, Issue $issue): RedirectResponse
    {
        $admin = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($admin, $issue, $validated): void {
            /** @var Issue $lockedIssue */
            $lockedIssue = Issue::query()->lockForUpdate()->findOrFail($issue->id);
            Gate::forUser($admin)->authorize('updateAdmin', $lockedIssue);

            $oldStatus = $lockedIssue->status;
            $oldPriority = $lockedIssue->priority;
            $oldAssignedTo = $lockedIssue->assigned_to;
            $oldAdminNote = $lockedIssue->admin_note;
            $oldResolutionNote = $lockedIssue->resolution_note;

            if (array_key_exists('status', $validated)) {
                $current = IssueStatus::tryFrom((string) $lockedIssue->status);
                if (! $current || ! in_array((string) $validated['status'], $current->administratorTransitions(), true)) {
                    throw ValidationException::withMessages(['status' => 'The issue changed and that status update is no longer allowed.']);
                }
            }

            $changes = [];
            foreach (['status', 'priority', 'assigned_to', 'admin_note', 'resolution_note'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $changes[$field] = $validated[$field];
                }
            }

            $newStatus = (string) ($changes['status'] ?? $oldStatus);
            $changes['resolved_at'] = in_array($newStatus, [IssueStatus::Resolved->value, IssueStatus::Closed->value], true)
                ? ($lockedIssue->resolved_at ?? now())
                : null;
            $lockedIssue->fill($changes)->save();

            $statusChanged = $oldStatus !== $lockedIssue->status;
            $assignmentChanged = $oldAssignedTo !== $lockedIssue->assigned_to;
            $priorityChanged = $oldPriority !== $lockedIssue->priority;
            $resolutionChanged = $oldResolutionNote !== $lockedIssue->resolution_note;
            $adminNoteChanged = $oldAdminNote !== $lockedIssue->admin_note;

            if ($statusChanged || $assignmentChanged || $priorityChanged || $resolutionChanged) {
                $status = IssueStatus::from($lockedIssue->status);
                $title = match (true) {
                    $statusChanged => $status->defaultHistoryTitle(),
                    $resolutionChanged => 'Resolution update',
                    $assignmentChanged => $lockedIssue->assigned_to ? 'Issue assigned' : 'Assignment cleared',
                    default => 'Priority updated',
                };
                $noteParts = [];
                if ($statusChanged) {
                    $from = IssueStatus::tryFrom($oldStatus)?->label() ?? ucfirst($oldStatus);
                    $noteParts[] = "Status changed from {$from} to {$status->label()}.";
                }
                if ($assignmentChanged) {
                    $assignee = $lockedIssue->assigned_to ? User::find($lockedIssue->assigned_to)?->name : null;
                    $noteParts[] = $assignee ? "Assigned to {$assignee}." : 'Removed current assignee.';
                }
                if ($priorityChanged) {
                    $noteParts[] = 'Priority changed from '.ucfirst($oldPriority).' to '.ucfirst($lockedIssue->priority).'.';
                }
                if ($resolutionChanged && filled($lockedIssue->resolution_note)) {
                    $noteParts[] = $lockedIssue->resolution_note;
                }

                $lockedIssue->statusHistories()->create([
                    'actor_id' => $admin->id,
                    'old_status' => $oldStatus,
                    'status' => $lockedIssue->status,
                    'title' => $title,
                    'note' => implode(' ', $noteParts) ?: null,
                    'is_public' => true,
                ]);
            }

            if ($adminNoteChanged) {
                $action = match (true) {
                    blank($oldAdminNote) && filled($lockedIssue->admin_note) => 'added',
                    filled($oldAdminNote) && blank($lockedIssue->admin_note) => 'cleared',
                    default => 'updated',
                };
                $lockedIssue->statusHistories()->create([
                    'actor_id' => $admin->id,
                    'old_status' => $oldStatus,
                    'status' => $lockedIssue->status,
                    'title' => 'Private admin note updated',
                    'note' => "Private administrator note {$action}.",
                    'is_public' => false,
                ]);
            }
        });

        return redirect()->route('admin.issues.show', $issue)->with('success', "Issue {$issue->reference_number} has been updated.");
    }
}
