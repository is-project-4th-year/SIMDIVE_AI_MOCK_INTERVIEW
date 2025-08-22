<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\UserProfile;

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
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_expires_at' => 'datetime',
    ];

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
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
