<?php

namespace App\Http\Requests;

use App\Models\KomplainFasilitas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusKomplainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status_penanganan' => ['required', Rule::in(['dilaporkan', 'diproses', 'selesai'])],
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $komplain = $this->route('komplain_fasilitas');
            if (!$komplain instanceof KomplainFasilitas) {
                return;
            }

            $current = $komplain->status_penanganan;
            $target  = $this->input('status_penanganan');

            // Aturan alur transisi status server-side: komplain dilaporkan harus diproses terlebih dahulu sebelum diselesaikan
            if ($current === 'dilaporkan' && $target === 'selesai') {
                $v->errors()->add('status_penanganan', 'Komplain harus diproses terlebih dahulu sebelum ditandai selesai.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'status_penanganan.required' => 'Status penanganan komplain wajib dipilih.',
            'status_penanganan.in'       => 'Pilihan status penanganan komplain tidak valid.',
        ];
    }
}
