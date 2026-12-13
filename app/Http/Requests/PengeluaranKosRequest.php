<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PengeluaranKosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && in_array(auth()->user()->role, ['admin', 'pemilik'], true);
    }

    public function rules(): array
    {
        return [
            'tanggal'    => ['required', 'date', 'before_or_equal:today'],
            'kategori'   => ['required', 'string', 'max:100'],
            'nominal'    => ['required', 'integer', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required'           => 'Tanggal pengeluaran wajib diisi.',
            'tanggal.date'               => 'Format tanggal tidak valid.',
            'tanggal.before_or_equal'    => 'Tanggal pengeluaran tidak boleh melebihi hari ini.',
            'kategori.required'          => 'Kategori pengeluaran wajib diisi.',
            'kategori.max'               => 'Kategori pengeluaran maksimal 100 karakter.',
            'nominal.required'           => 'Nominal pengeluaran wajib diisi.',
            'nominal.integer'            => 'Nominal pengeluaran harus berupa bilangan bulat.',
            'nominal.min'                => 'Nominal pengeluaran minimal Rp 1.',
            'keterangan.max'             => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
