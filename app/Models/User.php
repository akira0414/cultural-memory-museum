<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements \Illuminate\Contracts\Auth\MustVerifyEmail
{
    use Notifiable, \Laravel\Sanctum\HasApiTokens;

    protected static function booted(): void
    {
        static::updated(function (self $user): void {
            if ($user->wasChanged('password')) {
                $user->tokens()->delete();
            }
        });
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new \App\Notifications\VerifyEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPassword($token));
    }

    protected $fillable = ['name', 'email', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean', 'email_verified_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(ArchiveItem::class);
    }
}
