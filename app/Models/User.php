<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role',
        'is_active',
        'force_change_password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'      => 'datetime',
            'is_active'              => 'boolean',
            'force_change_password'  => 'boolean',
        ];
    }

    // Breeze butuh field "name" untuk ditampilkan di navbar, kita arahkan ke "nama"
    public function getNameAttribute(): string
    {
        return $this->nama;
    }

    public function penghuni()
    {
        return $this->hasOne(Penghuni::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isPenghuni(): bool
    {
        return $this->role === 'penghuni';
    }

    public function isPemilik(): bool
    {
        return $this->role === 'pemilik';
    }

    public function isDummyPenghuniEmail(): bool
    {
        if (! $this->isPenghuni()) {
            return false;
        }

        $email = strtolower(trim((string) $this->email));
        $noHp = trim((string) ($this->penghuni?->no_hp ?? ''));

        if ($noHp !== '' && $email === strtolower($noHp . '@koskos.com')) {
            return true;
        }

        return (bool) preg_match('/^[0-9+\-\s]{8,20}@koskos\.com$/', $email);
    }

    public function isEligibleForSelfPasswordReset(): bool
    {
        return $this->isPemilik() && (bool) $this->is_active && ! $this->isDummyPenghuniEmail();
    }
}