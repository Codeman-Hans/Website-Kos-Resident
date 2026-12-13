<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengeluaranKos extends Model
{
    protected $table = 'pengeluaran_kos';

    protected $fillable = [
        'user_id',
        'tanggal',
        'kategori',
        'nominal',
        'keterangan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
