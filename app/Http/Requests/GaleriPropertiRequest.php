<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GaleriPropertiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'tipe'     => ['required', 'in:properti,fasilitas_bersama'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'judul'    => ['nullable', 'string', 'max:150'],
            'is_utama' => ['nullable', 'boolean'],
            'fotos'    => ['required', 'array', 'min:1'],
            'fotos.*'  => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipe.required'  => 'Tipe galeri wajib dipilih.',
            'fotos.required' => 'Pilih minimal satu file foto untuk diunggah.',
            'fotos.*.image'  => 'Setiap file harus berupa gambar yang valid.',
            'fotos.*.mimes'  => 'Format foto harus JPG, JPEG, PNG, atau WebP.',
            'fotos.*.max'    => 'Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}
