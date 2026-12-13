<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GaleriProperti extends Model
{
    protected $table = 'galeri_properti';

    protected $fillable = [
        'tipe',
        'kategori',
        'judul',
        'path',
        'is_utama',
        'urutan',
    ];

    protected $casts = [
        'is_utama' => 'boolean',
        'urutan'   => 'integer',
    ];

    public const KATEGORI_PROPERTI = [
        'bangunan_utama' => 'Bangunan Utama',
        'tampak_depan'   => 'Tampak Depan',
        'koridor'        => 'Koridor / Akses',
    ];

    public const KATEGORI_FASILITAS = [
        'parkir'  => 'Area Parkir',
        'lobi'    => 'Lobi / Ruang Bersama',
        'dapur'   => 'Area Dapur',
        'lainnya' => 'Fasilitas Umum Lainnya',
    ];

    public function scopeProperti(Builder $query): Builder
    {
        return $query->where('tipe', 'properti');
    }

    public function scopeFasilitasBersama(Builder $query): Builder
    {
        return $query->where('tipe', 'fasilitas_bersama');
    }
}
