<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KamarFoto extends Model
{
    protected $table = 'kamar_fotos';

    protected $fillable = [
        'kamar_id',
        'path',
        'kategori',
        'keterangan',
        'is_utama',
        'urutan',
    ];

    protected $casts = [
        'is_utama' => 'boolean',
        'urutan'   => 'integer',
    ];

    public const KATEGORI_LABELS = [
        'kamar'          => 'Ruangan Kamar',
        'tempat_tidur'   => 'Tempat Tidur',
        'lemari'         => 'Lemari',
        'kamar_mandi'    => 'Kamar Mandi',
        'meja'           => 'Meja Kerja / Belajar',
        'fasilitas_lain' => 'Fasilitas Lainnya',
    ];

    public function kamar()
    {
        return $this->belongsTo(Kamar::class);
    }
}
