<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiPembayaranSewaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status_verifikasi' => ['required', Rule::in(['diterima', 'ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_verifikasi.required' => 'Keputusan verifikasi wajib ditentukan.',
            'status_verifikasi.in' => 'Keputusan verifikasi harus berupa diterima atau ditolak.',
            'catatan_admin.max' => 'Catatan admin tidak boleh lebih dari 1000 karakter.',
        ];
    }
}
