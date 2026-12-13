<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KamarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        $kamarId = $this->route('kamar')?->id;

        return [
            'nomor_kamar' => [
                'required',
                'string',
                'max:50',
                Rule::unique('kamar', 'nomor_kamar')->ignore($kamarId),
            ],
            'tipe_kamar' => [
                'required',
                'string',
                'max:100',
            ],
            'fasilitas' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'harga_per_bulan' => [
                'required',
                'numeric',
                'min:1',
            ],
            'status_kamar' => [
                'required',
                'in:tersedia,terisi,maintenance',
            ],
            'foto_kamar' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'foto_kamars' => [
                'nullable',
                'array',
            ],
            'foto_kamars.*' => [
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'kategori_foto' => [
                'nullable',
                'in:kamar,tempat_tidur,lemari,kamar_mandi,meja,fasilitas_lain',
            ],
            'keterangan_foto' => [
                'nullable',
                'string',
                'max:150',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nomor_kamar.required'     => 'Nomor kamar wajib diisi.',
            'nomor_kamar.unique'       => 'Nomor kamar sudah digunakan oleh kamar lain.',
            'tipe_kamar.required'      => 'Tipe kamar wajib diisi.',
            'harga_per_bulan.required' => 'Harga per bulan wajib diisi.',
            'harga_per_bulan.min'      => 'Harga per bulan minimal Rp 1.',
            'status_kamar.required'    => 'Status kamar wajib dipilih.',
            'status_kamar.in'          => 'Status kamar harus berupa tersedia, terisi, atau maintenance.',
            'foto_kamar.image'         => 'File foto kamar harus berupa gambar yang valid.',
            'foto_kamar.mimes'         => 'Format foto kamar harus JPG, JPEG, PNG, atau WebP.',
            'foto_kamar.max'           => 'Ukuran foto kamar maksimal 2 MB.',
            'foto_kamars.*.image'      => 'Setiap file galeri kamar harus berupa gambar yang valid.',
            'foto_kamars.*.mimes'      => 'Format foto galeri kamar harus JPG, JPEG, PNG, atau WebP.',
            'foto_kamars.*.max'        => 'Ukuran setiap foto maksimal 2 MB.',
        ];
    }
}
