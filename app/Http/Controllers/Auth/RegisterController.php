<?php

namespace App\Http\Controllers\Auth;

use App\Enums\FeaturePermission;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        $departments = Department::active()->orderBy('name')->get();

        return view('auth.register', compact('departments'));
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $role = UserRole::from($validated['role']);
        $isStudent = $role === UserRole::Student;

        $user = DB::transaction(fn (): User => User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $role->value,
            'department_id' => $validated['department_id'],
            'student_id' => $isStudent ? $validated['student_id'] : null,
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'permissions' => $isStudent ? FeaturePermission::defaultsForRole($role) : [],
            'is_active' => true,
            'registration_status' => $isStudent ? RegistrationStatus::Approved : RegistrationStatus::Pending,
            'approved_at' => $isStudent ? now() : null,
        ]));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->authenticatedRouteName())
            ->with('status', $isStudent
                ? 'Registration successful. Welcome to CampusFix.'
                : 'Registration successful. An Administrator must approve your account before portal access.');
    }
}
