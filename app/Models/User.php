<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use App\Models\UserProfile;
use App\Models\Session;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'email_verified_at',
        'email_verification_token',
        'two_factor_expires_at',
        'completed_onboarding',
        'first_dashboard_visit',
        'is_admin',
        'is_active',
        'last_login_at',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_expires_at' => 'datetime',
        'last_login_at' => 'datetime',
        'is_admin' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Role constants
    const ROLE_ADMIN = 'admin';
    const ROLE_USER = 'user';
    const ROLE_INSTRUCTOR = 'instructor';

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function interviewSessions()
    {
        return $this->hasMany(InterviewSession::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }

    public function isAdmin(): bool
    {
        return $this->is_admin || $this->role === self::ROLE_ADMIN;
    }

    public function isInstructor(): bool
    {
        return $this->role === self::ROLE_INSTRUCTOR;
    }

    public function updateLastLogin()
    {
        $this->update(['last_login_at' => now()]);
    }

    public function getUserData(Request $request)
    {
        $user = $request->user(); // or Auth::user()

        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'is_first_visit' => $user->first_dashboard_visit,
            'has_completed_onboarding' => $user->completed_onboarding
        ]);
    }

    /**
     * Get the role badge color for Bootstrap.
     */
    public function getRoleBadgeClass(): string
    {
        return match($this->role) {
            self::ROLE_ADMIN => 'bg-danger',
            self::ROLE_INSTRUCTOR => 'bg-info',
            self::ROLE_USER => 'bg-secondary',
            default => 'bg-light text-dark',
        };
    }

    /**
     * Get the role display name.
     */
    public function getRoleDisplayName(): string
    {
        return match($this->role) {
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_INSTRUCTOR => 'Instructor',
            self::ROLE_USER => 'User',
            default => 'Unknown',
        };
    }

    // Auto-create profile when user is created
    protected static function boot()
    {
        parent::boot();

        static::created(function ($user) {
            $user->profile()->create([
                'avatar_config' => UserProfile::generateAvatarConfig(),
                'onboarding_steps' => [],
            ]);
        });
    }
}
