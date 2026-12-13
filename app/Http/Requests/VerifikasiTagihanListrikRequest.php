<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifikasiTagihanListrikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status_tagihan' => ['required', Rule::in(['lunas', 'ditolak'])],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status_tagihan.required' => 'Keputusan verifikasi tagihan listrik wajib ditentukan.',
            'status_tagihan.in' => 'Keputusan verifikasi harus berupa lunas atau ditolak.',
            'catatan_admin.max' => 'Catatan admin tidak boleh lebih dari 1000 karakter.',
        ];
    }
}
