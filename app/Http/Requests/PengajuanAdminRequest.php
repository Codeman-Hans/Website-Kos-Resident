<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PengajuanAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('put') || $this->isMethod('patch');

        $rules = [
            'kamar_id'          => ['required', 'exists:kamar,id'],
            'nama_calon'        => ['required', 'string', 'max:255'],
            'no_hp'             => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'email'             => ['nullable', 'email', 'max:255'],
            'keterangan'        => ['nullable', 'string', 'max:1000'],
            'tanggal_pengajuan' => ['required', 'date'],
            'rencana_masuk'     => ['nullable', 'date'],
        ];

        if ($isUpdate) {
            $rules['status_pengajuan'] = ['required', 'in:menunggu,ditolak'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'kamar_id.required'          => 'Kamar wajib dipilih.',
            'kamar_id.exists'            => 'Kamar yang dipilih tidak valid.',
            'nama_calon.required'        => 'Nama calon penghuni wajib diisi.',
            'no_hp.required'             => 'Nomor HP wajib diisi.',
            'no_hp.regex'                => 'Format nomor HP tidak valid (8-20 digit).',
            'email.email'                => 'Format email tidak valid.',
            'tanggal_pengajuan.required' => 'Tanggal pengajuan wajib diisi.',
            'status_pengajuan.in'        => 'Status pengajuan hanya boleh menunggu atau ditolak. Gunakan tombol ACC untuk menyetujui.',
        ];
    }
}
