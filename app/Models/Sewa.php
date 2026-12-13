<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sewa extends Model
{
    protected $table = 'sewa';

    protected $fillable = [
        'pengajuan_id',
        'kamar_id',
        'penghuni_id',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_checkout',
        'catatan_checkout',
        'harga_sewa',
        'pola_bayar',
        'status_sewa',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }

    public function penghuni()
    {
        return $this->belongsTo(Penghuni::class);
    }

    public function pembayaran()
    {
        return $this->hasMany(PembayaranSewa::class);
    }

    public function rekonsiliasi()
    {
        return $this->hasMany(RekonsiliasiPembayaran::class);
    }

    public function tagihanListrik()
    {
        return $this->hasMany(TagihanListrik::class);
    }

    public function komplain()
    {
        return $this->hasMany(KomplainFasilitas::class);
    }
}
