<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penghuni extends Model
{
    use HasFactory;

    protected $table = 'penghuni';

    protected $fillable = [
        'user_id',
        'nama_lengkap',
        'nik',
        'no_hp',
        'alamat_asal',
        'kontak_darurat',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sewa()
    {
        return $this->hasMany(Sewa::class);
    }
}
