<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TagihanListrik extends Model
{
    protected $table = 'tagihan_listrik';

    protected $fillable = [
        'sewa_id',
        'bulan',
        'tahun',
        'nominal_tagihan',
        'tanggal_bayar',
        'bukti_transfer',
        'status_tagihan',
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
}
