<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FeaturePermission;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ManageRegistrationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistrationApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $admin = $request->user();
        $registrations = User::query()
            ->with('department')
            ->where('registration_status', RegistrationStatus::Pending->value)
            ->whereIn('role', [UserRole::Teacher->value, UserRole::Staff->value])
            ->oldest()
            ->paginate(15);

        return view('admin.registrations.index', compact('admin', 'registrations'));
    }

    public function approve(ManageRegistrationRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $registration = User::query()->lockForUpdate()->findOrFail($user->id);

            abort_unless(
                $registration->isRegistrationPending()
                && in_array($registration->role, [UserRole::Teacher->value, UserRole::Staff->value], true),
                422,
                'This registration is not eligible for approval.'
            );

            $registration->update([
                'registration_status' => RegistrationStatus::Approved,
                'permissions' => FeaturePermission::defaultsForRole($registration->role),
                'is_active' => true,
                'approved_at' => now(),
                'approved_by' => $request->user()->id,
                'rejected_at' => null,
                'rejected_by' => null,
            ]);
        });

        return back()->with('success', "Registration for {$user->name} has been approved.");
    }

    public function reject(ManageRegistrationRequest $request, User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            $registration = User::query()->lockForUpdate()->findOrFail($user->id);

            abort_unless(
                $registration->isRegistrationPending()
                && in_array($registration->role, [UserRole::Teacher->value, UserRole::Staff->value], true),
                422,
                'This registration is not eligible for rejection.'
            );

            $registration->update([
                'registration_status' => RegistrationStatus::Rejected,
                'permissions' => [],
                'is_active' => false,
                'approved_at' => null,
                'approved_by' => null,
                'rejected_at' => now(),
                'rejected_by' => $request->user()->id,
            ]);
        });

        return back()->with('success', "Registration for {$user->name} has been rejected.");
    }
}
