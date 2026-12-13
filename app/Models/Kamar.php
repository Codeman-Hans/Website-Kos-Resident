<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kamar extends Model
{
    use HasFactory;

    protected $table = 'kamar';

    protected $fillable = [
        'nomor_kamar',
        'tipe_kamar',
        'fasilitas',
        'harga_per_bulan',
        'status_kamar',
    ];

    public function pengajuan()
    {
        return $this->hasMany(Pengajuan::class);
    }

    public function sewa()
    {
        return $this->hasMany(Sewa::class);
    }

    public function fotos()
    {
        return $this->hasMany(KamarFoto::class)
            ->orderByDesc('is_utama')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
