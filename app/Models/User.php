<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['entity_id', 'name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the entity that the user belongs to.
     *
     * @return BelongsTo<Entity, $this>
     */
    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    /**
     * Get all transactions created by this user.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'created_by');
    }

    /**
     * Get all transactions approved by this user.
     *
     * @return HasMany<Transaction, $this>
     */
    public function approvedTransactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'approved_by');
    }

    /**
     * Get all journals created by this user.
     *
     * @return HasMany<Journal, $this>
     */
    public function journals(): HasMany
    {
        return $this->hasMany(Journal::class, 'created_by');
    }

    /**
     * Get all periods closed by this user.
     *
     * @return HasMany<Period, $this>
     */
    public function closedPeriods(): HasMany
    {
        return $this->hasMany(Period::class, 'closed_by');
    }

    /**
     * Get all audit logs recorded for this user.
     *
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Determine whether the user has the admin role.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Determine whether the user has the bendahara role.
     */
    public function isBendahara(): bool
    {
        return $this->role === UserRole::Bendahara;
    }

    /**
     * Determine whether the user has the ketua role.
     */
    public function isKetua(): bool
    {
        return $this->role === UserRole::Ketua;
    }

    /**
     * Determine whether the user has the pengawas role.
     */
    public function isPengawas(): bool
    {
        return $this->role === UserRole::Pengawas;
    }

    /**
     * Determine whether the user has the pembaca role.
     */
    public function isPembaca(): bool
    {
        return $this->role === UserRole::Pembaca;
    }
}
