<?php

namespace App\Http\Controllers\Staff;

use App\Enums\IssueStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\FilterAssignedIssuesRequest;
use App\Http\Requests\Staff\UpdateAssignedIssueRequest;
use App\Models\Category;
use App\Models\Issue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IssueController extends Controller
{
    public function index(FilterAssignedIssuesRequest $request): View
    {
        $staff = $request->user();
        $filters = $request->validated();
        $categories = Category::active()->orderBy('name')->get();
        $issues = Issue::query()
            ->where('assigned_to', $staff->id)
            ->with(['category', 'location'])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('staff.issues.index', compact('staff', 'issues', 'filters', 'categories'));
    }

    public function show(Request $request, Issue $issue): View
    {
        Gate::authorize('view', $issue);
        $staff = $request->user();
        $issue->load(['category', 'location', 'reporter:id,name', 'attachments']);
        $statusHistory = $issue->statusHistories()->publiclyVisible()->with('actor:id,name')->get()
            ->each(fn ($history) => $history->setAttribute('note', $history->publicNoteFor($issue)));
        unset($issue->admin_note);

        return view('staff.issues.show', compact('staff', 'issue', 'statusHistory'));
    }

    public function edit(Request $request, Issue $issue): View
    {
        Gate::authorize('updateAssignedWorkflow', $issue);
        $staff = $request->user();
        $issue->load(['category', 'location', 'reporter:id,name']);
        $current = IssueStatus::tryFrom((string) $issue->status);
        $allowedStatuses = collect($current?->staffTransitions() ?? [])->map(fn (string $status) => IssueStatus::from($status));
        unset($issue->admin_note);

        return view('staff.issues.edit', compact('staff', 'issue', 'allowedStatuses'));
    }

    public function update(UpdateAssignedIssueRequest $request, Issue $issue): RedirectResponse
    {
        $staff = $request->user();
        $validated = $request->validated();

        DB::transaction(function () use ($staff, $issue, $validated): void {
            /** @var Issue $lockedIssue */
            $lockedIssue = Issue::query()->lockForUpdate()->findOrFail($issue->id);
            Gate::forUser($staff)->authorize('updateAssignedWorkflow', $lockedIssue);
            $current = IssueStatus::tryFrom((string) $lockedIssue->status);
            $newStatus = (string) $validated['status'];

            if (! $current || ! in_array($newStatus, $current->staffTransitions(), true)) {
                throw ValidationException::withMessages(['status' => 'The issue changed and that status update is no longer allowed.']);
            }

            $oldStatus = $lockedIssue->status;
            $lockedIssue->status = $newStatus;
            if ($newStatus === IssueStatus::Resolved->value) {
                $lockedIssue->resolution_note = $validated['work_note'];
                $lockedIssue->resolved_at = now();
            } else {
                $lockedIssue->resolved_at = null;
            }
            $lockedIssue->save();

            $statusChanged = $oldStatus !== $newStatus;
            $lockedIssue->statusHistories()->create([
                'actor_id' => $staff->id,
                'old_status' => $oldStatus,
                'status' => $newStatus,
                'title' => $statusChanged
                    ? IssueStatus::from($newStatus)->defaultHistoryTitle()
                    : ($newStatus === IssueStatus::Resolved->value ? 'Resolution update' : 'Progress update'),
                'note' => $validated['work_note'],
                'is_public' => true,
            ]);
        });

        return redirect()->route('staff.issues.show', $issue)->with('success', 'Your work update has been recorded.');
    }
}
