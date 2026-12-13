<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KomplainFasilitas extends Model
{
    protected $table = 'komplain_fasilitas';

    protected $fillable = [
        'sewa_id',
        'tanggal_lapor',
        'deskripsi_masalah',
        'foto_bukti',
        'status_penanganan',
    ];

    public function sewa()
    {
        return $this->belongsTo(Sewa::class);
    }
}
