<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'unit_kerja_id',
        'role',
        'photo',
        'nomor_wa',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke tabel roles
    public function roleRelation(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    // Relasi ke tabel unit_kerja
    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class, 'unit_kerja_id', 'id');
    }

    // Menghubungkan User dengan Pejabat
    public function pejabat(): HasOne
    {
        return $this->hasOne(Pejabat::class, 'user_id', 'id');
    }

    // Helper 4 Role RBAC
    public function isAdmin(): bool
    {
        return (int) $this->role_id === 1;
    }

    public function isCamat(): bool
    {
        return (int) $this->role_id === 2;
    }

    public function isKasubagOrKasi(): bool
    {
        return (int) $this->role_id === 3;
    }

    public function isPetugas(): bool
    {
        return (int) $this->role_id === 4;
    }

    public function hasGlobalAccess(): bool
    {
        return $this->isAdmin() || $this->isCamat();
    }
}