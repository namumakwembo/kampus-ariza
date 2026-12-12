<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'is_staff' => 'boolean',
        ];
    }

    /** @return HasMany<CampusReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(CampusReport::class);
    }

    public function isStaff(): bool
    {
        return (bool) $this->is_staff;
    }

    public function markEmailAsVerified(): bool
    {
        $verifiedAt = $this->freshTimestamp();
        $updated = $this->newQuery()->whereKey($this->getKey())
            ->where('email', $this->email)->whereNull('email_verified_at')
            ->update(['email_verified_at' => $verifiedAt]);

        if ($updated === 1) {
            $this->email_verified_at = $verifiedAt;
        }

        return $updated === 1;
    }
}
