<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RekonsiliasiPembayaran extends Model
{
    protected $table = 'rekonsiliasi_pembayaran';

    protected $fillable = [
        'sewa_id',
        'pembayaran_sewa_id',
        'siklus_mulai',
        'siklus_selesai',
        'catatan_pemeriksaan',
        'riwayat_koreksi',
        'diperiksa_oleh',
        'diperiksa_at',
    ];

    protected function casts(): array
    {
        return [
            'siklus_mulai'    => 'date',
            'siklus_selesai'  => 'date',
            'riwayat_koreksi' => 'array',
            'diperiksa_at'    => 'datetime',
        ];
    }

    public function sewa()
    {
        return $this->belongsTo(Sewa::class);
    }

    public function pembayaranSewa()
    {
        return $this->belongsTo(PembayaranSewa::class);
    }

    public function diperiksaOleh()
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh');
    }
}
