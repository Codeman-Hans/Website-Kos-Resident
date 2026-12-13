<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalKomplainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isPenghuni();
    }

    public function rules(): array
    {
        return [
            'deskripsi_masalah' => ['required', 'string', 'max:1000'],
            'foto_bukti'        => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'deskripsi_masalah.required' => 'Deskripsi masalah kerusakan / komplain wajib diisi.',
            'deskripsi_masalah.max'      => 'Deskripsi masalah maksimal 1000 karakter.',
            'foto_bukti.image'           => 'Berkas lampiran harus berupa gambar (JPG atau PNG).',
            'foto_bukti.mimes'           => 'Format foto harus berupa JPG, JPEG, atau PNG.',
            'foto_bukti.max'             => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
