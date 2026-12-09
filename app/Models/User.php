<?php

namespace App\Models;

use App\Enums\FeaturePermission;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MustVerifyEmail, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'student_id',
        'email',
        'email_verified_at',
        'password',
        'role',
        'permissions',
        'is_active',
        'registration_status',
        'approved_at',
        'approved_by',
        'rejected_at',
        'rejected_by',
        'department_id',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'registration_status' => RegistrationStatus::class,
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->role === null) {
                $user->role = UserRole::Student->value;
            }

            if ($user->permissions === null) {
                $user->permissions = FeaturePermission::defaultsForRole($user->role);
            }

            if ($user->is_active === null) {
                $user->is_active = true;
            }

            if ($user->registration_status === null) {
                $user->registration_status = RegistrationStatus::Approved;
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function reportedIssues(): HasMany
    {
        return $this->hasMany(Issue::class, 'reporter_id');
    }

    public function assignedIssues(): HasMany
    {
        return $this->hasMany(Issue::class, 'assigned_to');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rejected_by');
    }

    public function scopeAdmins(Builder $query): Builder
    {
        return $query->where('role', UserRole::Admin->value);
    }

    public function scopeStudents(Builder $query): Builder
    {
        return $query->where('role', UserRole::Student->value);
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where('registration_status', RegistrationStatus::Approved->value)
            ->whereNotNull('email_verified_at')
            ->where('role', UserRole::Staff->value)
            ->where(function (Builder $sub): void {
                $sub->whereJsonContains('permissions', FeaturePermission::ViewAssignedIssues->value)
                    ->orWhereJsonContains('permissions', FeaturePermission::UpdateAssignedIssues->value)
                    ->orWhere('permissions', 'like', '%"'.FeaturePermission::ManageIssues->value.'"%');
            });
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin->value;
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff->value;
    }

    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher->value;
    }

    public function isStudent(): bool
    {
        return $this->role === UserRole::Student->value;
    }

    public function hasPermission(FeaturePermission|string $permission): bool
    {
        if (! $this->is_active || ! $this->isRegistrationApproved() || ! $this->hasVerifiedEmail()) {
            return false;
        }

        $key = $permission instanceof FeaturePermission ? $permission->value : $permission;

        if (! in_array($key, FeaturePermission::allowedForRole((string) $this->role), true)) {
            return false;
        }

        $stored = $this->permissions ?? [];

        if (in_array($key, $stored, true)) {
            return true;
        }

        return in_array(FeaturePermission::ManageIssues->value, $stored, true)
            && in_array($key, FeaturePermission::legacyGrantsForRole((string) $this->role), true);
    }

    /**
     * @param  list<FeaturePermission|string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    public function roleLabel(): string
    {
        return UserRole::tryFrom((string) $this->role)?->label() ?? ucfirst((string) $this->role);
    }

    public function isRegistrationApproved(): bool
    {
        return $this->registration_status === RegistrationStatus::Approved;
    }

    public function isRegistrationPending(): bool
    {
        return $this->registration_status === RegistrationStatus::Pending;
    }

    public function isRegistrationRejected(): bool
    {
        return $this->registration_status === RegistrationStatus::Rejected;
    }

    public function authenticatedRouteName(): string
    {
        if (! $this->hasVerifiedEmail()) {
            return 'verification.notice';
        }

        if (! $this->isRegistrationApproved()) {
            return 'registration.status';
        }

        return $this->dashboardRouteName();
    }

    public function dashboardRouteName(): string
    {
        if ($this->isAdmin()) {
            return match (true) {
                $this->hasPermission(FeaturePermission::ViewAdminDashboard) => 'admin.dashboard',
                $this->hasPermission(FeaturePermission::ViewAllIssues) => 'admin.issues.index',
                $this->hasPermission(FeaturePermission::ManageLocations) => 'admin.locations.index',
                $this->hasPermission(FeaturePermission::ManageUsers) => 'admin.users.index',
                default => 'home',
            };
        }

        if ($this->isStaff()) {
            return $this->hasAnyPermission([
                FeaturePermission::ViewAssignedIssues,
                FeaturePermission::UpdateAssignedIssues,
            ]) ? 'staff.dashboard' : 'home';
        }

        return match (true) {
            $this->hasPermission(FeaturePermission::ViewStudentPortal) => 'student.dashboard',
            $this->hasPermission(FeaturePermission::CreateIssues) => 'student.issues.create',
            default => 'home',
        };
    }

    /** @return list<string> */
    public function effectivePermissions(): array
    {
        return array_values(array_filter(
            FeaturePermission::allowedForRole((string) $this->role),
            fn (string $permission): bool => $this->hasPermission($permission)
        ));
    }
}
