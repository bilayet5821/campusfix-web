<?php

namespace App\Http\Controllers\Staff;

use App\Enums\IssueStatus;
use App\Http\Controllers\Controller;
use App\Models\Issue;
use App\Models\IssueStatusHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $staff = $request->user();
        $assigned = Issue::query()->where('assigned_to', $staff->id);
        $statusCounts = (clone $assigned)->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $stats = [
            'total' => (int) $statusCounts->sum(),
            'pending' => (int) ($statusCounts[IssueStatus::UnderReview->value] ?? 0),
            'in_progress' => (int) ($statusCounts[IssueStatus::InProgress->value] ?? 0),
            'resolved' => (int) ($statusCounts[IssueStatus::Resolved->value] ?? 0),
        ];
        $recentIssues = (clone $assigned)->with(['category', 'location'])->latest()->limit(6)->get();
        $recentActivity = IssueStatusHistory::query()
            ->publiclyVisible()
            ->whereHas('issue', fn ($query) => $query->where('assigned_to', $staff->id))
            ->with(['issue:id,reference_number,title,assigned_to,resolution_note', 'actor:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->each(fn (IssueStatusHistory $entry) => $entry->setAttribute('note', $entry->publicNoteFor($entry->issue)));

        return view('staff.dashboard', compact('staff', 'stats', 'recentIssues', 'recentActivity'));
    }
}
