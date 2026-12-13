<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TagihanListrikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $tagihanId = $this->route('tagihan_listrik')?->id;

        return [
            'sewa_id' => ['required', 'integer', 'exists:sewa,id'],
            'bulan' => [
                'required',
                'integer',
                'between:1,12',
                Rule::unique('tagihan_listrik', 'bulan')
                    ->where(fn ($q) => $q->where('sewa_id', $this->sewa_id)->where('tahun', $this->tahun))
                    ->ignore($tagihanId),
            ],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'nominal_tagihan' => ['required', 'numeric', 'min:1'],
            'tanggal_bayar' => ['nullable', 'date'],
            'status_tagihan' => ['required', Rule::in(['belum_bayar', 'menunggu_verifikasi', 'lunas', 'ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'sewa_id.required' => 'Kontrak sewa wajib dipilih.',
            'sewa_id.exists' => 'Kontrak sewa tidak ditemukan.',
            'bulan.required' => 'Bulan tagihan wajib dipilih.',
            'bulan.between' => 'Bulan tagihan harus bernilai antara 1 sampai 12.',
            'bulan.unique' => 'Tagihan listrik untuk kontrak sewa, bulan, dan tahun tersebut sudah pernah dibuat.',
            'tahun.required' => 'Tahun tagihan wajib diisi.',
            'tahun.min' => 'Tahun minimal 2000.',
            'tahun.max' => 'Tahun maksimal 2100.',
            'nominal_tagihan.required' => 'Nominal tagihan listrik wajib diisi.',
            'nominal_tagihan.min' => 'Nominal tagihan minimal Rp 1.',
            'status_tagihan.required' => 'Status tagihan wajib dipilih.',
            'status_tagihan.in' => 'Status tagihan tidak valid.',
        ];
    }
}
