<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengajuan extends Model
{
    protected $table = 'pengajuan';

    protected $fillable = [
        'kode_pengajuan_hash',
        'kamar_id',
        'nama_calon',
        'no_hp',
        'email',
        'keterangan',
        'tanggal_pengajuan',
        'rencana_masuk',
        'status_pengajuan',
        'diproses_oleh',
        'diproses_at',
    ];

    /**
     * Kolom yang disembunyikan dari serialisasi model (array/JSON).
     */
    protected $hidden = [
        'kode_pengajuan_hash',
    ];

    /**
     * Generate token pelacakan 128-bit acak CSPRNG.
     * Format: PENG- diikuti 32 karakter hexadecimal kapital.
     */
    public static function generateToken(): string
    {
        return 'PENG-' . strtoupper(bin2hex(random_bytes(16)));
    }

    /**
     * Normalisasi token pelacakan dan hitung hash SHA-256.
     */
    public static function hashToken(string $token): string
    {
        $normalized = strtoupper(trim($token));
        return hash('sha256', $normalized);
    }

    /**
     * Masking nama pemohon untuk menjaga privasi pada halaman publik.
     */
    public function getMaskedNamaAttribute(): string
    {
        $parts = explode(' ', trim($this->nama_calon));
        $maskedParts = array_map(function ($part) {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return $part . '*';
            }
            return mb_substr($part, 0, 2) . str_repeat('*', max(1, $len - 2));
        }, $parts);

        return implode(' ', $maskedParts);
    }

    /**
     * Masking nomor HP pemohon untuk menjaga privasi pada halaman publik.
     */
    public function getMaskedNoHpAttribute(): string
    {
        $noHp = preg_replace('/[^\d+]/', '', (string) $this->no_hp);
        $len = strlen($noHp);
        if ($len <= 6) {
            return substr($noHp, 0, 2) . '****';
        }
        return substr($noHp, 0, 4) . '****' . substr($noHp, -3);
    }

    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }

    public function diprosesOleh()
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function sewa()
    {
        return $this->hasOne(Sewa::class);
    }
}
