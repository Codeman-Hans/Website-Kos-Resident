<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PenghuniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $penghuniId = $this->route('penghuni')?->id;

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists(User::class, 'id')->where(function ($query) {
                    $query->where('role', 'penghuni');
                }),
                Rule::unique('penghuni', 'user_id')->ignore($penghuniId),
            ],
            'nama_lengkap' => [
                'required',
                'string',
                'max:255',
            ],
            'nik' => [
                'required',
                'string',
                'max:50',
                Rule::unique('penghuni', 'nik')->ignore($penghuniId),
            ],
            'no_hp' => [
                'required',
                'string',
                'max:20',
                'regex:/^[0-9+\-\s]{8,20}$/',
            ],
            'alamat_asal' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'kontak_darurat' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required'      => 'Akun pengguna penghuni wajib dipilih.',
            'user_id.exists'        => 'Akun pengguna yang dipilih tidak valid atau bukan bertipe penghuni.',
            'user_id.unique'        => 'Akun pengguna tersebut sudah terhubung dengan data penghuni lain.',
            'nama_lengkap.required' => 'Nama lengkap penghuni wajib diisi.',
            'nik.required'          => 'NIK wajib diisi.',
            'nik.unique'            => 'NIK sudah terdaftar pada penghuni lain.',
            'no_hp.required'        => 'Nomor HP wajib diisi.',
            'no_hp.regex'           => 'Format nomor HP tidak valid (8-20 digit angka).',
        ];
    }
}
