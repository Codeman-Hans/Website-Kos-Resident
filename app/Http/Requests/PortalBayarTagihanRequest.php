<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalBayarTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isPenghuni();
    }

    public function rules(): array
    {
        return [
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'bukti_transfer.required' => 'Pilih file bukti transfer terlebih dahulu.',
            'bukti_transfer.file' => 'Bukti transfer harus berupa berkas valid.',
            'bukti_transfer.mimes' => 'Bukti transfer harus berformat JPG, PNG, atau PDF.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 2 MB.',
        ];
    }
}
