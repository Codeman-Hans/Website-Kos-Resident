<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KomplainFasilitasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'sewa_id'           => ['required', 'integer', 'exists:sewa,id'],
            'tanggal_lapor'     => ['required', 'date'],
            'deskripsi_masalah' => ['required', 'string', 'max:1000'],
            'status_penanganan' => ['required', Rule::in(['dilaporkan', 'diproses', 'selesai'])],
        ];
    }

    public function messages(): array
    {
        return [
            'sewa_id.required'           => 'Kontrak sewa kamar wajib dipilih.',
            'sewa_id.exists'             => 'Kontrak sewa tidak ditemukan.',
            'tanggal_lapor.required'     => 'Tanggal lapor komplain wajib diisi.',
            'deskripsi_masalah.required' => 'Deskripsi masalah wajib diisi.',
            'deskripsi_masalah.max'      => 'Deskripsi masalah maksimal 1000 karakter.',
            'status_penanganan.required' => 'Status penanganan wajib dipilih.',
            'status_penanganan.in'       => 'Status penanganan tidak valid.',
        ];
    }
}
