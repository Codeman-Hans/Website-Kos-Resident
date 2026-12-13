<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranSewa extends Model
{
    protected $table = 'pembayaran_sewa';

    protected $fillable = [
        'sewa_id',
        'tanggal_bayar',
        'periode_mulai',
        'periode_selesai',
        'nominal',
        'bukti_transfer',
        'status_verifikasi',
        'catatan_admin',
        'verified_by',
        'verified_at',
    ];

    public function sewa()
    {
        return $this->belongsTo(Sewa::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function rekonsiliasi()
    {
        return $this->hasOne(RekonsiliasiPembayaran::class);
    }
}
