<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengajuanPublicRequest extends FormRequest
{
    /**
     * Calon penghuni publik tidak memerlukan login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pengajuan sewa kamar oleh calon penghuni.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kamar_id' => [
                'required',
                'integer',
                Rule::exists('kamar', 'id')->where(function ($query) {
                    $query->where('status_kamar', 'tersedia');
                }),
            ],
            'nama_calon' => [
                'required',
                'string',
                'max:255',
            ],
            'no_hp' => [
                'required',
                'string',
                'regex:/^[0-9+\-\s]{8,20}$/',
            ],
            'email' => [
                'nullable',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class, 'email'),
            ],
            'rencana_masuk' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'keterangan' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * Pesan kesalahan validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kamar_id.required'            => 'Pilih kamar yang ingin diajukan sewa.',
            'kamar_id.exists'              => 'Kamar yang dipilih sudah tidak tersedia atau tidak ditemukan.',
            'nama_calon.required'          => 'Nama lengkap calon penghuni wajib diisi.',
            'nama_calon.max'               => 'Nama lengkap maksimal 255 karakter.',
            'no_hp.required'               => 'Nomor HP / WhatsApp wajib diisi.',
            'no_hp.regex'                  => 'Nomor HP harus berupa angka valid (8-20 digit).',
            'email.email'                  => 'Format alamat email tidak valid.',
            'email.unique'                 => 'Email ini sudah terdaftar sebagai akun pengguna kos. Gunakan email lain.',
            'rencana_masuk.date'           => 'Format tanggal rencana masuk tidak valid.',
            'rencana_masuk.after_or_equal' => 'Rencana tanggal masuk tidak boleh tanggal lampau (minimal hari ini).',
            'keterangan.max'               => 'Keterangan tambahan maksimal 1000 karakter.',
        ];
    }
}
